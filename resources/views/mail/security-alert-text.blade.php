Alerta de segurança no CCB Nexus

{{ $summary }}

Tipo: {{ $type }}
Quando: {{ now()->format('d/m/Y H:i:s') }}
@foreach ($context as $key => $value)
{{ $key }}: {{ $value ?? '-' }}
@endforeach

Se não reconhece esta ação, veja o registo de auditoria e troque as credenciais envolvidas.
