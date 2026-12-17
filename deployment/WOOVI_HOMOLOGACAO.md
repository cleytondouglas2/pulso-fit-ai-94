# Woovi — homologação isolada
A branch não é usada pelos serviços Render atuais. Não publicar nem mesclar antes da revisão financeira.

## Entrega inicial
- WooviSandbox.php: transporte PHP exclusivamente sandbox; cobrança e consulta Pix, criação/aprovação separada e consulta Pix Out; verificação RSA-SHA256 sobre o corpo original.
- woovi_sandbox_test.php: testes com transporte simulado e assinatura RSA local. Não consulta saldo, não usa credenciais reais e não movimenta dinheiro.
- AppID exclusivamente no backend; nunca publicar em GitHub. Criar credencial sandbox com escopos mínimos em https://app.woovi-sandbox.com/.
- Documentação: https://developers.woovi.com/docs/charge/how-to-create-charge-using-api ; https://developers.woovi.com/en/docs/payment/payment-flow ; https://developers.woovi.com/en/docs/webhook/seguranca/webhook-signature-validation

## Critérios obrigatórios antes da produção
1. Validar a modalidade contratada (recebimento, Pix Out, modelo de subcontas/afiliadas ou BaaS) e tarifas reais. Não presumir que o contrato permite custodiar valores de terceiros.
2. Confirmar permissões AppID, consulta de chave Pix, saldos, criação e aprovação separada de Pix Out no sandbox. A chave pública sandbox deve vir da fonte confiável oficial, com rotação; não de dados enviados pelo webhook.
3. Implementar roteamento por adquirente no backend, cofre separado para AppID e versão imutável de credencial por cobrança/saque. Operações MisticPay antigas permanecem na MisticPay; nenhuma transferência automática entre PSPs. Não contornar bloqueio atual em AcquirerControl.php.
4. Implementar persistência de correlationID antes de chamadas de escrita, vínculo de carteira e valor em centavos; conciliar estados ambíguos por GET com o mesmo ID, sem recriar pagamentos.
5. Webhook dedicado com validação de assinatura, consulta autenticada da cobrança/pagamento e conferência de valor, conta, ID e estado. Deduplicar eventos em transação de banco; nunca creditar duas vezes. Não marcar saque como pago até CONFIRMED. Tratar devoluções/MED, chargebacks aplicáveis, falhas e estados desconhecidos sem reembolso duplicado.
6. Integrar painel Super Admin, Pix rápido/público, revendedor, API e worker de conciliação. Separar Pix In de Pix Out, manter 2FA, limites, KYC, reserva de saldo e aprovação por risco. Validar saldo real e custos por PSP, sem usar saldo MisticPay para liquidar na Woovi.
7. Testar em ambiente isolado, revisar alteração, executar regressões financeiras, validar backup e rollback. Só depois criar implantação dedicada e considerar ativação mediante aprovação operacional.
