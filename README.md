# Parcelamentos

Controle dos parcelamentos dos clientes do escritório: envio da guia e confirmação do pagamento de cada parcela, com alerta para os parcelamentos perto de serem perdidos.

Feito com base na gestão que a empresa já usa hoje. O layout foi copiado do sistema atual:

![Sistema atual](docs/sistema-atual.png)

## Como rodar

```bash
php bin/criar-banco.php
php -S localhost:8000 -t public
```

- `index.php`: cronograma de parcelamentos
- `gestor.php`: painel da gestora com as entregas do mês

Para testar na hora, cada parcela com guia enviada tem o botão **desfazer**, que volta uma etapa (paga → aguardando pagamento → guia não enviada). Assim dá para repetir o envio da guia e a confirmação do pagamento quantas vezes quiser.

Testes das regras: `php bin/testar.php`
