@extends('documentos.layout')

@section('titulo', 'Termos e condições de uso')

@section('conteudo')
    <section class="space-y-2">
        <h2 class="text-base font-semibold text-tinta">1. Identificação</h2>
        <p>O sistema MRS Logística é disponibilizado por [RAZÃO SOCIAL], inscrita no CNPJ sob o nº [CNPJ], com sede em [ENDEREÇO COMPLETO], doravante denominada MRS.</p>
        <p>Ao acessar o sistema, o usuário declara ter lido e aceito estes termos.</p>
    </section>

    <section class="space-y-2">
        <h2 class="text-base font-semibold text-tinta">2. Finalidade</h2>
        <p>O sistema destina-se à gestão das operações de transporte da MRS e de suas filiais: viagens, abastecimentos, manutenções, veículos, motoristas e acerto semanal.</p>
        <p>O uso é restrito a finalidades profissionais ligadas a essas operações.</p>
    </section>

    <section class="space-y-2">
        <h2 class="text-base font-semibold text-tinta">3. Perfis de acesso</h2>
        <ul class="list-disc space-y-1 pl-5">
            <li>Administrador: acesso a todas as filiais, usuários e configurações.</li>
            <li>Filial: acesso aos dados da própria filial. A edição depende da autorização definida pela MRS.</li>
            <li>Motorista: acesso aos próprios dados e às próprias viagens.</li>
        </ul>
        <p>Somente o administrador cria, altera ou desativa acessos.</p>
    </section>

    <section class="space-y-2">
        <h2 class="text-base font-semibold text-tinta">4. Responsabilidades do usuário</h2>
        <ul class="list-disc space-y-1 pl-5">
            <li>Manter a senha em sigilo. O acesso é pessoal e intransferível.</li>
            <li>Lançar informações verdadeiras e completas.</li>
            <li>Comunicar à MRS qualquer uso indevido da sua conta.</li>
            <li>Não tentar acessar dados de outras filiais ou de outros usuários sem autorização.</li>
        </ul>
    </section>

    <section class="space-y-2">
        <h2 class="text-base font-semibold text-tinta">5. Lançamentos e conferência</h2>
        <p>Viagens registradas ou alteradas por motoristas ficam aguardando conferência e só entram nos valores após confirmação.</p>
        <p>Semanas fechadas não aceitam alterações, salvo reabertura pelo administrador.</p>
        <p>Todas as inclusões, alterações e exclusões ficam registradas com usuário, data e hora.</p>
    </section>

    <section class="space-y-2">
        <h2 class="text-base font-semibold text-tinta">6. Disponibilidade</h2>
        <p>A MRS empenha-se em manter o sistema disponível, mas poderá suspendê-lo para manutenção, atualização ou por motivo de segurança, sem aviso prévio quando necessário.</p>
    </section>

    <section class="space-y-2">
        <h2 class="text-base font-semibold text-tinta">7. Suspensão do acesso</h2>
        <p>O acesso poderá ser desativado em caso de descumprimento destes termos, desligamento do usuário ou encerramento da relação com a filial.</p>
    </section>

    <section class="space-y-2">
        <h2 class="text-base font-semibold text-tinta">8. Propriedade</h2>
        <p>O sistema, sua marca e seu conteúdo pertencem à MRS. É vedada a cópia, a reprodução ou a engenharia reversa.</p>
    </section>

    <section class="space-y-2">
        <h2 class="text-base font-semibold text-tinta">9. Dados pessoais</h2>
        <p>O tratamento de dados pessoais segue a Política de Privacidade, parte integrante destes termos.</p>
    </section>

    <section class="space-y-2">
        <h2 class="text-base font-semibold text-tinta">10. Alterações e foro</h2>
        <p>Estes termos podem ser atualizados a qualquer tempo. A versão vigente estará sempre disponível no perfil do usuário.</p>
        <p>Fica eleito o foro da comarca de [CIDADE/UF] para dirimir questões decorrentes destes termos.</p>
        <p>Contato: [E-MAIL DE CONTATO].</p>
    </section>
@endsection
