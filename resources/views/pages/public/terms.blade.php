@php
    $version = config('nexus.terms.version');
    $versionLabel = \Carbon\Carbon::parse($version)->locale('pt_BR')->translatedFormat('d \d\e F \d\e Y');
    $privacyEmail = config('nexus.terms.privacy_email');
    $sections = [
        'objetivo' => 'Para que serve este termo',
        'acesso' => 'Quem pode acessar',
        'responsabilidades' => 'Suas responsabilidades',
        'dados' => 'Dados pessoais que tratamos',
        'finalidade' => 'Por que usamos esses dados',
        'compartilhamento' => 'Com quem os dados são compartilhados',
        'seguranca' => 'Segurança e registros de uso',
        'guarda' => 'Por quanto tempo guardamos',
        'direitos' => 'Seus direitos como titular',
        'alteracoes' => 'Mudanças neste termo',
    ];
@endphp
<!DOCTYPE html>
<html lang="pt-BR">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>{{ __('Termo de acesso e privacidade') }} · {{ config('app.name') }}</title>
        <x-favicon />
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="bg-gray-100 font-sans text-slate-800 antialiased">
        <div class="mx-auto max-w-3xl px-4 py-8 sm:py-12">
            <header class="flex flex-col items-center text-center">
                <a href="/" class="inline-flex rounded-xl outline-none focus-visible:ring-2 focus-visible:ring-primary-500">
                    <x-brand-logo layout="column" class="gap-2 [&_span.block]:text-2xl [&_span.block]:font-bold [&_span.block]:tracking-tight" />
                </a>
                <h1 class="mt-6 text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">{{ __('Termo de Acesso, Responsabilidade e Privacidade') }}</h1>
                <p class="mt-2 text-sm text-slate-600">
                    {{ __('Uso do CCB Nexus e tratamento de dados pessoais conforme a LGPD (Lei nº 13.709/2018).') }}
                </p>
                <p class="mt-3 inline-flex rounded-full bg-white px-3 py-1 text-xs font-semibold text-slate-600 shadow-sm" data-terms-version="{{ $version }}">
                    {{ __('Versão de :date', ['date' => $versionLabel]) }}
                </p>
            </header>

            <div class="mt-8 rounded-2xl bg-white p-5 shadow-sm sm:p-6">
                <h2 class="text-sm font-semibold text-slate-900">{{ __('Resumo em poucas linhas') }}</h2>
                <ul class="mt-3 space-y-2 text-sm leading-relaxed text-slate-700">
                    <li class="flex gap-2"><span class="font-bold text-primary-600" aria-hidden="true">•</span> {{ __('O acesso é pessoal: não empreste sua senha nem sua conta.') }}</li>
                    <li class="flex gap-2"><span class="font-bold text-primary-600" aria-hidden="true">•</span> {{ __('Use o sistema só para as atividades da Congregação que lhe foram confiadas.') }}</li>
                    <li class="flex gap-2"><span class="font-bold text-primary-600" aria-hidden="true">•</span> {{ __('Os dados dos irmãos são sigilosos: não copie, não repasse e não publique fora do sistema.') }}</li>
                    <li class="flex gap-2"><span class="font-bold text-primary-600" aria-hidden="true">•</span> {{ __('Suas ações ficam registradas para segurança de todos.') }}</li>
                    <li class="flex gap-2"><span class="font-bold text-primary-600" aria-hidden="true">•</span> {{ __('Você pode pedir a qualquer momento para ver, corrigir ou apagar seus dados.') }}</li>
                </ul>
            </div>

            <nav aria-label="{{ __('Seções do termo') }}" class="mt-6 rounded-2xl bg-white p-5 shadow-sm sm:p-6">
                <h2 class="text-sm font-semibold text-slate-900">{{ __('Neste termo') }}</h2>
                <ol class="mt-3 grid grid-cols-1 gap-1 text-sm sm:grid-cols-2">
                    @foreach ($sections as $id => $title)
                        <li>
                            <a href="#{{ $id }}" class="inline-flex min-h-11 items-center gap-2 rounded-lg px-2 text-slate-700 hover:bg-slate-50 hover:text-primary-700">
                                <span class="w-5 text-right font-semibold text-slate-400">{{ $loop->iteration }}.</span> {{ $title }}
                            </a>
                        </li>
                    @endforeach
                </ol>
            </nav>

            <article class="mt-6 space-y-8 rounded-2xl bg-white p-5 text-sm leading-relaxed text-slate-700 shadow-sm sm:p-8 sm:text-base">
                <section id="objetivo" class="scroll-mt-6">
                    <h2 class="text-lg font-semibold text-slate-900">1. {{ $sections['objetivo'] }}</h2>
                    <p class="mt-2">O CCB Nexus é o sistema usado pela secretaria e pelos colaboradores da Congregação Cristã no Brasil para organizar agenda, batismos, reuniões, salas, avisos e listas da regional. Este termo explica as regras de uso do sistema e como os dados pessoais são tratados. Ao pedir acesso e ao usar o sistema, você declara que leu e concorda com ele.</p>
                </section>

                <section id="acesso" class="scroll-mt-6">
                    <h2 class="text-lg font-semibold text-slate-900">2. {{ $sections['acesso'] }}</h2>
                    <p class="mt-2">O acesso é liberado somente para colaboradores indicados por quem responde pela regional ou pela administração. Cada pedido é analisado e pode ser aprovado ou recusado. Cada pessoa enxerga apenas as informações da regional, administração ou casa de oração em que atua, e apenas as funções que lhe foram atribuídas.</p>
                    <p class="mt-2">O acesso pode ser suspenso ou retirado a qualquer momento, por exemplo quando a pessoa deixa a função, quando há uso indevido ou quando a liderança assim decidir.</p>
                </section>

                <section id="responsabilidades" class="scroll-mt-6">
                    <h2 class="text-lg font-semibold text-slate-900">3. {{ $sections['responsabilidades'] }}</h2>
                    <p class="mt-2">Ao usar o CCB Nexus, você se compromete a:</p>
                    <ul class="mt-2 list-disc space-y-1 pl-5">
                        <li>manter sua senha em sigilo, usar uma senha forte e não compartilhar sua conta com ninguém;</li>
                        <li>usar o sistema apenas para as atividades da Congregação ligadas à sua função;</li>
                        <li>não copiar, fotografar, exportar ou repassar dados de irmãos, irmãs ou colaboradores para fora do sistema, salvo quando isso fizer parte da sua função (por exemplo, a lista de batismos oficial);</li>
                        <li>não publicar dados pessoais em redes sociais, grupos de mensagem ou sites sem autorização;</li>
                        <li>manter corretas as informações que cadastrar e corrigi-las quando perceber um erro;</li>
                        <li>sair da conta em computadores compartilhados;</li>
                        <li>avisar a secretaria imediatamente se suspeitar que alguém usou sua conta ou que dados foram expostos.</li>
                    </ul>
                    <p class="mt-2">O uso indevido pode levar à suspensão do acesso, sem prejuízo das responsabilidades previstas em lei.</p>
                </section>

                <section id="dados" class="scroll-mt-6">
                    <h2 class="text-lg font-semibold text-slate-900">4. {{ $sections['dados'] }}</h2>
                    <p class="mt-2">Tratamos apenas os dados necessários para o funcionamento do sistema:</p>
                    <ul class="mt-2 list-disc space-y-1 pl-5">
                        <li><strong>do pedido de acesso:</strong> nome, e-mail, telefone (opcional), regional, administração, departamento, nome de quem autoriza e a mensagem enviada;</li>
                        <li><strong>da conta:</strong> nome, e-mail, telefone, foto de perfil (opcional), funções e escopo de atuação;</li>
                        <li><strong>do uso:</strong> data e hora de acesso, endereço IP e registro das ações feitas no sistema;</li>
                        <li><strong>das atividades:</strong> informações de agenda, eventos, batismos, reuniões e de quem atende cada culto.</li>
                    </ul>
                    <p class="mt-2">Algumas dessas informações revelam vínculo com uma organização religiosa, o que a LGPD considera dado pessoal sensível. Por isso, esses dados são tratados com cuidado redobrado e somente para as finalidades descritas a seguir, com o seu consentimento expresso dado ao aceitar este termo.</p>
                </section>

                <section id="finalidade" class="scroll-mt-6">
                    <h2 class="text-lg font-semibold text-slate-900">5. {{ $sections['finalidade'] }}</h2>
                    <ul class="mt-2 list-disc space-y-1 pl-5">
                        <li>analisar e liberar seu pedido de acesso;</li>
                        <li>identificar você no sistema e proteger sua conta;</li>
                        <li>organizar a agenda, os serviços e as comunicações da regional;</li>
                        <li>enviar mensagens sobre o seu acesso, como a confirmação de aprovação e a redefinição de senha;</li>
                        <li>manter a segurança, investigar uso indevido e cumprir obrigações legais.</li>
                    </ul>
                    <p class="mt-2">Os dados não são usados para propaganda e não são vendidos.</p>
                </section>

                <section id="compartilhamento" class="scroll-mt-6">
                    <h2 class="text-lg font-semibold text-slate-900">6. {{ $sections['compartilhamento'] }}</h2>
                    <p class="mt-2">Os dados ficam disponíveis apenas para as pessoas da estrutura da Congregação que precisam deles para exercer sua função, respeitando a regional e a administração de cada um. Também são processados por prestadores de serviço necessários ao funcionamento do sistema, como a hospedagem e o envio de e-mails, que só podem usá-los para esse fim. Os dados podem ainda ser fornecidos a autoridades quando a lei exigir.</p>
                </section>

                <section id="seguranca" class="scroll-mt-6">
                    <h2 class="text-lg font-semibold text-slate-900">7. {{ $sections['seguranca'] }}</h2>
                    <p class="mt-2">O sistema usa conexão protegida (HTTPS), senhas armazenadas de forma criptografada, verificação em duas etapas para funções sensíveis e controle de permissões por regional. As ações importantes, como aprovações, alterações e exclusões, ficam registradas com data, hora e autor, para que seja possível saber quem fez o quê.</p>
                </section>

                <section id="guarda" class="scroll-mt-6">
                    <h2 class="text-lg font-semibold text-slate-900">8. {{ $sections['guarda'] }}</h2>
                    <p class="mt-2">Os dados da conta são mantidos enquanto você tiver acesso ao sistema. Pedidos de acesso recusados e contas encerradas são guardados apenas pelo tempo necessário para segurança e prestação de contas, e depois são eliminados ou anonimizados. Registros de acesso são guardados pelo prazo exigido em lei.</p>
                </section>

                <section id="direitos" class="scroll-mt-6">
                    <h2 class="text-lg font-semibold text-slate-900">9. {{ $sections['direitos'] }}</h2>
                    <p class="mt-2">Pela LGPD (art. 18), você pode pedir a qualquer momento:</p>
                    <ul class="mt-2 list-disc space-y-1 pl-5">
                        <li>a confirmação de que tratamos seus dados e o acesso a eles;</li>
                        <li>a correção de dados incompletos, errados ou desatualizados;</li>
                        <li>a anonimização, o bloqueio ou a eliminação de dados desnecessários;</li>
                        <li>informações sobre com quem seus dados foram compartilhados;</li>
                        <li>a revogação do seu consentimento, sabendo que sem ele o acesso ao sistema é encerrado.</li>
                    </ul>
                    @if ($privacyEmail)
                        <div class="mt-4 rounded-xl border border-primary-100 bg-primary-50 p-4">
                            <p class="font-semibold text-slate-900">{{ __('Como fazer o pedido') }}</p>
                            <p class="mt-1">{{ __('Escreva para') }} <a href="mailto:{{ $privacyEmail }}" class="font-semibold text-primary-700 underline underline-offset-4">{{ $privacyEmail }}</a> {{ __('informando seu nome e o e-mail usado no sistema. Respondemos no prazo previsto em lei.') }}</p>
                        </div>
                    @endif
                </section>

                <section id="alteracoes" class="scroll-mt-6">
                    <h2 class="text-lg font-semibold text-slate-900">10. {{ $sections['alteracoes'] }}</h2>
                    <p class="mt-2">Este termo pode ser atualizado. A versão vigente fica sempre nesta página, com a data no topo. Quando houver mudança importante, avisaremos pelo próprio sistema ou por e-mail.</p>
                </section>
            </article>

            <footer class="mt-8 flex flex-col items-center gap-3 text-center text-sm text-slate-600">
                <div class="flex flex-wrap justify-center gap-3">
                    <a href="{{ route('access.request') }}" class="inline-flex min-h-11 items-center rounded-xl bg-primary-600 px-5 font-semibold text-white shadow-sm hover:bg-primary-700">{{ __('Pedir acesso') }}</a>
                    <a href="{{ route('login') }}" class="inline-flex min-h-11 items-center rounded-xl border border-slate-300 bg-white px-5 font-semibold text-slate-700 hover:bg-slate-50">{{ __('Entrar') }}</a>
                </div>
                <p>{{ __('Congregação Cristã no Brasil · CCB Nexus') }}</p>
            </footer>
        </div>
    </body>
</html>
