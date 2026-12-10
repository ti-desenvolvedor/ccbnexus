<?php

namespace App\Livewire\Public;

use App\Models\AccessRequest;
use App\Models\Administration;
use App\Models\PublicDepartment;
use App\Models\Regional;
use App\Rules\SafeEmail;
use App\Services\Auth\AccessRequestSubmissionGuard;
use App\Services\Auth\LoginCaptcha;
use Livewire\Component;

class AccessRequestForm extends Component
{
    public string $name = '';

    public string $email = '';

    public string $phone = '';

    public string $message = '';

    public string $authorizer_name = '';

    public string $department_name = '';

    public ?int $public_department_id = null;

    public ?int $regional_id = null;

    public ?int $administration_id = null;

    public string $website = '';

    public string $captcha = '';

    public bool $accept_terms = false;

    public function refreshCaptcha(): void
    {
        LoginCaptcha::for('access_request')->issue();
        $this->captcha = '';
    }

    public function updatedRegionalId(): void
    {
        $this->administration_id = null;
        $this->public_department_id = null;
    }

    public function updatedPublicDepartmentId(mixed $value): void
    {
        if (! $value) {
            return;
        }

        $department = PublicDepartment::query()->find((int) $value);
        if ($department) {
            $this->department_name = (string) $department->name;
        }
    }

    public function submit(AccessRequestSubmissionGuard $guard): void
    {
        if ($guard->isBot($this->website)) {
            $this->finishSubmission();

            return;
        }

        $guard->ensureAllowed(request()->ip(), $this->captcha);

        $data = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', new SafeEmail, 'max:255'],
            'phone' => ['nullable', 'string', 'max:40'],
            'message' => ['required', 'string', 'min:10', 'max:2000'],
            'authorizer_name' => ['required', 'string', 'max:255'],
            'department_name' => ['required', 'string', 'max:255'],
            'public_department_id' => ['nullable', 'integer', 'exists:public_departments,id'],
            'regional_id' => ['required', 'exists:regionals,id'],
            'administration_id' => ['nullable', 'exists:administrations,id'],
            'accept_terms' => ['accepted'],
        ], [
            'accept_terms.accepted' => __('Para enviar o pedido, aceite o termo de acesso e privacidade.'),
            'message.required' => __('Escreva uma mensagem a explicar o pedido.'),
            'message.min' => __('A mensagem deve ter pelo menos :min caracteres.'),
            'authorizer_name.required' => __('Indique o nome de quem autoriza o acesso.'),
            'department_name.required' => __('Indique o departamento.'),
            'regional_id.required' => __('Selecione a regional.'),
        ]);

        if ($data['administration_id'] ?? null) {
            $adm = Administration::query()->find($data['administration_id']);
            if ($adm && (int) $adm->regional_id !== (int) $data['regional_id']) {
                $this->addError('administration_id', __('A administração não pertence à regional selecionada.'));

                return;
            }
        }

        if ($data['public_department_id'] ?? null) {
            $dept = PublicDepartment::query()
                ->with(['administration', 'prayerHouse.administration'])
                ->find($data['public_department_id']);
            if (! $dept || (int) $dept->contextRegionalId() !== (int) $data['regional_id']) {
                $this->addError('public_department_id', __('O departamento não pertence à regional selecionada.'));

                return;
            }
            $data['department_name'] = $dept->name;
        }

        unset($data['accept_terms']);

        AccessRequest::query()->create(array_merge($data, [
            'status' => 'pending',
            'meta' => [
                'terms' => [
                    'version' => (string) config('nexus.terms.version'),
                    'accepted_at' => now()->toIso8601String(),
                    'ip' => request()->ip(),
                ],
            ],
        ]));
        $guard->recordSubmission(request()->ip());
        $this->finishSubmission();
    }

    private function finishSubmission(): void
    {
        session()->flash('status', __('Pedido enviado. Entraremos em contacto.'));
        $this->reset([
            'name', 'email', 'phone', 'message', 'authorizer_name', 'department_name',
            'public_department_id', 'regional_id', 'administration_id', 'website', 'captcha', 'accept_terms',
        ]);
    }

    public function render()
    {
        $captchaRequired = app(AccessRequestSubmissionGuard::class)->captchaRequired(request()->ip());

        $regionals = Regional::query()->where('is_active', true)->orderBy('name')->get();
        $administrations = $this->regional_id
            ? Administration::query()->where('regional_id', $this->regional_id)->orderBy('name')->get()
            : collect();
        $departments = $this->regional_id
            ? PublicDepartment::query()
                ->where('is_active', true)
                ->forRegionalContext((int) $this->regional_id)
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get(['id', 'name'])
            : collect();

        return view('livewire.public.access-request-form', [
            'regionals' => $regionals,
            'administrations' => $administrations,
            'departments' => $departments,
            'captchaRequired' => $captchaRequired,
            'captchaStamp' => LoginCaptcha::for('access_request')->stamp(),
        ]);
    }
}
