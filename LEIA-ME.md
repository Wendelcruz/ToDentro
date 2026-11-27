# Tô Dentro — versão 1.1 (MVP)

Plataforma de ingressos para Belo Horizonte com **duas áreas totalmente separadas**:

- **Área geral**: aberta a todos, com eventos de qualquer classificação indicativa e ingressos livres criados pelo produtor (Inteira, Meia-entrada, VIP…), cada um com uma cor.
- **Área exclusiva +18 (Privê)**: só abre com **link de convite + idade mínima de 18 anos + PIN pessoal**, pedido a cada acesso. Ingressos Casal, Solteiro e Solteira, com cores fixas.

Feita em **PHP 8 + MySQL, sem dependências externas**, para rodar em qualquer plano de hospedagem da Hostinger.

---

## O que já funciona

**Separação entre as áreas (testada)**
- Eventos +18 nunca aparecem na área geral. O endereço geral de um evento +18 responde "página não encontrada", então nem confirma que o evento existe.
- Sem PIN não se vê nada da área +18: lista, página do evento, ingresso ou pedido.
- Em "Meus ingressos", os ingressos +18 ficam ocultos até digitar o PIN; aparece só um aviso discreto.
- A área se fecha sozinha após 30 minutos sem uso, ao sair da conta ou no botão "Sair da área +18".
- E-mails de compras e avisos +18 não citam o nome do evento.
- O PIN bloqueia por 15 minutos após várias tentativas erradas. Dá para trocar o PIN em Minha conta, confirmando a senha.

**Participante**
- Cadastro aberto, sem convite: nome, CPF validado, data de nascimento e celular. Contas e compras só para maiores de 18 anos; menores vão aos eventos da área geral com ingresso comprado por um adulto.
- Pode ver os eventos da área geral sem login. Para comprar, precisa entrar.
- Lista de eventos da cidade, com filtro por região e por data, e selo de classificação indicativa (Livre, 10+, 12+, 14+, 16+, 18+).
- Página do evento com capa, fotos, descrição, links, e endereço exato liberado só após a compra (opcional por evento).
- Compra por Pix, cartão de crédito ou débito na página segura do gateway; o site nunca recebe número de cartão. Casal (+18) pede nome e CPF do par e gera 2 QR Codes.
- "Meus ingressos" com QR Code na cor do tipo e avisos do produtor.
- Desistência em até 7 dias com reembolso integral, incluindo a taxa (exigência do CDC).
- Suporte por chamados, troca de senha, "esqueci minha senha", exclusão da conta.

**Produtor (gerente do evento)**
- Escolher, ao criar o evento, se ele é da **área geral** ou da **área +18**. A escolha trava depois que os ingressos são cadastrados.
- Criar e editar eventos com capa, até 12 fotos (as imagens são regravadas para apagar a localização do GPS), endereço, bairro, região e links
- Área geral: tipos de ingresso livres (nome, preço, quantidade e cor). Área +18: Casal / Solteiro / Solteira. Pausar e reativar; o preço trava após a primeira venda.
- Classificação indicativa do evento
- Escolher se a taxa é paga pelo comprador ou absorvida
- Painel do evento: resumo por tipo e cor, lista de participantes com contato (e-mail e WhatsApp), exportação em planilha (CSV)
- **Caixa por evento**: vendas, taxa, parte do produtor, reembolsos, repasses; liberação 2 dias após o fim do evento; pedido de repasse via Pix
- Avisos para os compradores (no site e por e-mail)
- Gerar **links de convite para a área +18**, com limite de usos e validade; copiar o link ou enviar pelo WhatsApp
- Criar logins de portaria para a equipe
- Cancelar o evento estornando todos os pedidos

**Portaria (equipe)**
- Leitura do QR Code pela câmera do celular; a tela fica verde na cor do ingresso, amarela se o ingresso já entrou e vermelha se for inválido
- Código manual e busca por nome ou CPF
- Contador ao vivo de quem entrou

**Administrador (você)**
- Visão geral: membros, produtores, vendas, receita de taxas
- Aprovar pedidos de produtor, bloquear usuários, configurar o split do Asaas por produtor
- Cidades e regiões (BH já vem cadastrada com 6 regiões); ativar uma cidade nova quando for lançar
- Repasses: ver pedidos, marcar como pagos com o ID do Pix
- Ver e responder todos os chamados

---

## Instalar na Hostinger

1. **Crie o banco**: hPanel → *Bancos de dados* → *Gerenciamento* → crie um banco MySQL e um usuário. Anote o nome do banco, o usuário e a senha (normalmente começam com `u123456789_`).
2. **Versão do PHP**: hPanel → *Avançado* → *Configuração PHP* → escolha **PHP 8.2 ou superior**.
3. **Envie os arquivos**: hPanel → *Gerenciador de arquivos* → abra `public_html` → envie o `todentro.zip` → clique com o botão direito → *Extrair*. Os arquivos (`index.php`, `install.php`, pastas `app`, `assets`…) precisam ficar **direto dentro de `public_html`**. Se forem extraídos dentro de uma pasta `todentro`, mova o conteúdo para fora dela.
4. **Instale**: abra `https://seudominio.com.br/install.php`, preencha os dados do banco e crie seu acesso de administrador.
5. **Apague o `install.php`** pelo Gerenciador de arquivos. Ele já se bloqueia sozinho depois da instalação, mas apagar é mais seguro.
6. **SSL**: hPanel → *Segurança* → *SSL* → ative. Depois, no arquivo `.htaccess`, apague o `#` do início das duas linhas abaixo de "Força HTTPS".
7. **Primeiro acesso**: o produtor cria a conta normalmente em *Criar conta* e marca "Sou produtor". Entre como administrador → *Usuários* e aprove essa conta como produtor. Para liberar alguém na área +18, gere um link em *Convites +18* e envie para a pessoa.

> O site começa em **modo de teste de pagamento**: as compras são simuladas e nenhum dinheiro circula. Use esse modo para testar tudo com seus primeiros produtores.

---

## Ativar pagamentos reais (Asaas)

O Asaas foi escolhido porque aceita Pix, cartão de crédito e débito, oferece **subcontas com split** (o dinheiro de cada produtor é separado automaticamente) e tem página de pagamento própria, então o cartão nunca passa pelo seu servidor.

1. Crie uma conta no **sandbox** do Asaas (ambiente de testes) e gere a chave de API.
2. Edite o `config.php` (Gerenciador de arquivos):
   ```php
   'payments' => [
       'gateway' => 'asaas',
       'asaas' => [
           'base_url' => 'https://api-sandbox.asaas.com/v3',
           'api_key' => 'SUA_CHAVE',
           'webhook_token' => 'INVENTE_UM_TOKEN_LONGO',
       ],
   ],
   ```
3. No painel do Asaas → *Integrações* → *Webhooks*: cadastre a URL `https://seudominio.com.br/webhook/asaas`, informe o mesmo token e marque os eventos de **cobrança** (pagamento confirmado, recebido, estornado, vencido, removido).
4. No Asaas, cadastre o seu domínio (exigido para o redirecionamento depois do pagamento).
5. **Split por produtor** (opcional): habilite o split em *Integrações → Segurança*, crie a subconta do produtor e cole o `walletId` dele em *Admin → Usuários*. Com isso, a parte do produtor cai direto na subconta dele a cada venda. Sem `walletId`, o dinheiro fica na conta da plataforma e o repasse é feito via Pix depois do evento (aba Caixa).
6. **Teste tudo no sandbox**: compra, Pix, cartão, desistência e reembolso. Só depois troque `base_url` para `https://api.asaas.com/v3` e use a chave de produção.

> ⚠️ A integração com o Asaas foi escrita conforme a documentação, mas **ainda não foi testada contra o sandbox real**. O ambiente onde o sistema foi construído não tinha acesso à internet. O passo 6 é obrigatório antes de vender de verdade.

---

## Antes do lançamento

- **Conteúdo +18**: confirme com o Asaas (ou outro gateway) se a categoria dos seus eventos +18 é aceita antes de vender.
- **Revisão jurídica**: os textos de Termos e Privacidade são modelos iniciais. Valide com um advogado, principalmente a guarda de dinheiro de terceiros quando não houver split.
- **E-mail**: o sistema usa o envio padrão da Hostinger. Crie a caixa `nao-responda@seudominio` no hPanel e ajuste `mail_from` no `config.php`, para os e-mails não caírem no spam.
- **Câmera na portaria**: a leitura pela câmera funciona no **Chrome para Android**. No iPhone (Safari), a portaria usa o código digitado ou a busca por nome/CPF. Recomendação: celulares Android na entrada.
- **Backup**: ative os backups automáticos do banco no hPanel.

## Próximos passos sugeridos

1. Testar o Asaas no sandbox (pagamento, webhook, estorno, split)
2. Verificação de identidade com foto do documento e selfie (reforça o controle de idade da área +18)
3. Leitura de QR na câmera do iPhone
4. Cupons de desconto e lista de cortesias
5. Aplicativo (PWA) e notificações
6. Mapa de eventos e expansão para outras cidades (já suportado em *Admin → Cidades*)

---

## Estrutura

```
index.php          roteador
install.php        instalador (apagar após instalar)
config.example.php modelo de configuração (o instalador gera config.php)
app/               regras de negócio, rotas, pagamentos, banco
views/             telas
assets/            CSS, JS (QR Code e leitor da portaria), imagens
uploads/           capas e fotos enviadas (scripts bloqueados)
storage/           logs (acesso bloqueado)
```

Segurança incluída: senhas com hash, proteção CSRF em todos os formulários, consultas preparadas (sem SQL injection), limite de tentativas de login, cookies de sessão protegidos, pastas internas bloqueadas, uploads regravados e sem execução de scripts.
