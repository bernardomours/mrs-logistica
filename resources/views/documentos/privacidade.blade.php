@extends('documentos.layout')

@section('titulo', 'Política de privacidade')

@section('conteudo')
    <section class="space-y-2">
        <h2 class="text-base font-semibold text-tinta">1. Controladora</h2>
        <p>[RAZÃO SOCIAL], CNPJ nº [CNPJ], com sede em [ENDEREÇO COMPLETO], é a controladora dos dados pessoais tratados no sistema MRS Logística, nos termos da Lei nº 13.709/2018 (LGPD).</p>
        <p>Encarregado pelo tratamento de dados: [NOME DO ENCARREGADO], [E-MAIL DO ENCARREGADO].</p>
    </section>

    <section class="space-y-2">
        <h2 class="text-base font-semibold text-tinta">2. Dados tratados</h2>
        <ul class="list-disc space-y-1 pl-5">
            <li>Identificação: nome, CPF, e-mail e telefone.</li>
            <li>Motoristas: CNH (número, categoria e validade), data de admissão e percentual de comissão.</li>
            <li>Operação: viagens, rotas, valores, abastecimentos, hodômetro, manutenções e veículos.</li>
            <li>Acesso: data e hora de entrada, endereço IP, navegador e registro das ações realizadas.</li>
        </ul>
    </section>

    <section class="space-y-2">
        <h2 class="text-base font-semibold text-tinta">3. Finalidades e bases legais</h2>
        <ul class="list-disc space-y-1 pl-5">
            <li>Gestão das viagens, do acerto semanal e do pagamento de comissões: execução de contrato.</li>
            <li>Registros fiscais, trabalhistas e contábeis: cumprimento de obrigação legal.</li>
            <li>Controle de acesso, auditoria e prevenção de fraudes: legítimo interesse.</li>
        </ul>
    </section>

    <section class="space-y-2">
        <h2 class="text-base font-semibold text-tinta">4. Acesso aos dados</h2>
        <p>Cada usuário vê apenas o que seu perfil permite: o administrador acessa todas as filiais; o perfil Filial acessa a própria filial; o motorista acessa somente os próprios dados.</p>
    </section>

    <section class="space-y-2">
        <h2 class="text-base font-semibold text-tinta">5. Compartilhamento</h2>
        <p>Os dados não são vendidos. Podem ser compartilhados apenas com:</p>
        <ul class="list-disc space-y-1 pl-5">
            <li>o provedor de hospedagem do sistema ([NOME DO PROVEDOR]);</li>
            <li>o fornecedor de inteligência artificial usado na leitura de imagens de tabelas de frete (Anthropic), restrito às imagens enviadas para esse fim;</li>
            <li>autoridades públicas, quando houver obrigação legal ou ordem judicial.</li>
        </ul>
    </section>

    <section class="space-y-2">
        <h2 class="text-base font-semibold text-tinta">6. Armazenamento e segurança</h2>
        <p>Os dados são armazenados em servidores protegidos, com acesso por senha criptografada, controle por perfil e registro das operações.</p>
        <p>Os dados são mantidos pelo tempo necessário às finalidades acima e aos prazos legais. Encerrado esse prazo, são excluídos ou anonimizados.</p>
    </section>

    <section class="space-y-2">
        <h2 class="text-base font-semibold text-tinta">7. Cookies</h2>
        <p>O sistema usa apenas cookies essenciais ao login e à segurança da sessão. Não há cookies de publicidade ou rastreamento.</p>
    </section>

    <section class="space-y-2">
        <h2 class="text-base font-semibold text-tinta">8. Direitos do titular</h2>
        <p>O titular pode solicitar confirmação do tratamento, acesso, correção, anonimização, portabilidade ou eliminação dos dados, nos limites da lei, pelo e-mail [E-MAIL DO ENCARREGADO].</p>
    </section>

    <section class="space-y-2">
        <h2 class="text-base font-semibold text-tinta">9. Alterações</h2>
        <p>Esta política pode ser atualizada a qualquer tempo. A versão vigente estará sempre disponível no perfil do usuário.</p>
    </section>
@endsection
