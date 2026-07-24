# Dojo — Coliseu de Clãs

Site separado de matchmaking 1x1 com fila por janela de custo, chat entre
oponentes e MMR estilo Elo. Mesmo estilo visual do site principal do
Coliseu (dourado sobre fundo escuro, fonte Cinzel).

## Instalação

1. Suba a pasta inteira `dojo/` pra sua hospedagem (pode ser um subdomínio
   tipo `dojo.seusite.com` ou uma subpasta `seusite.com/dojo/`).
2. Confirme que o PHP da hospedagem tem a extensão **pdo_sqlite** habilitada
   (é praticamente universal — quase toda hospedagem PHP já vem com ela).
3. As pastas `data/` e `uploads/prints/` precisam ter permissão de escrita
   (chmod 755 ou 775, a depender da hospedagem).
4. Não precisa criar nenhum banco de dados manualmente — o arquivo
   `data/dojo.sqlite` é criado sozinho na primeira vez que alguém acessa
   o site.
5. Pronto. Acesse `register.php` pra criar a primeira conta.

**Importante:** a primeira conta criada no site vira administrador
automaticamente (é quem vai resolver as disputas em `admin.php`). Crie a
conta do dono/staff do servidor primeiro, antes de divulgar o link.

## Como funciona

- **Conta**: só usuário + senha (sem e-mail). Ao criar a conta, você
  escolhe seu custo (20 a 110), que define sua janela de matchmaking.
- **Janelas de custo**: 20-40 · 50-60 · 70-80 · 90-110. A fila procura
  primeiro alguém na sua mesma janela; se não achar ninguém em ~20
  segundos, passa a aceitar também a janela vizinha (por isso um custo 40
  pode ocasionalmente cair contra um custo 50).
- **Partida**: assim que os dois são pareados, ambos vão pra uma sala com
  chat e o botão de reportar o resultado.
- **Resultado**: um jogador reporta quem venceu; o outro precisa confirmar
  clicando na mesma opção. Se os dois discordarem, a partida vira uma
  disputa — aí é preciso enviar um print (PNG/JPG/WEBP) pra um
  administrador resolver em `admin.php`.
- **MMR**: sistema Elo (K=32), começando em 1200. Vencer alguém com MMR
  mais alto rende mais pontos do que vencer alguém com MMR mais baixo —
  exatamente o comportamento pedido.

## Estrutura de arquivos

```
dojo/
├── config/db.php          → conexão SQLite + criação automática do schema
├── includes/
│   ├── auth.php            → sessão / login
│   ├── functions.php       → janelas de custo, cálculo de Elo, pareamento
│   ├── header.php / footer.php
├── css/dojo.css
├── api/                    → endpoints AJAX (fila, chat, report, disputa)
├── data/dojo.sqlite        → banco de dados (criado automaticamente)
├── uploads/prints/         → prints enviados em disputas
├── index.php               → dashboard
├── register.php / login.php / logout.php
├── fila.php                → tela de matchmaking (com polling)
├── partida.php             → sala da partida (chat + reportar resultado)
├── ranking.php             → leaderboard por janela
└── admin.php               → resolução de disputas
```

## Limitações conhecidas / possíveis melhorias futuras

- Sem recuperação de senha (não há e-mail cadastrado, como pedido). Se
  esquecer a senha, só um admin mexendo direto no banco pode resetar.
- O pareamento acontece "sob demanda" a cada checagem da fila (não existe
  um processo rodando o tempo todo) — funciona bem porque as duas pontas
  fazem polling ao mesmo tempo, mas não é um matchmaking instantâneo de
  verdade.
- O painel de admin resolve disputas manualmente; não há um bot de
  Discord integrado (como no sistema original) — mas a lógica de
  reportar/confirmar/discordar reproduz a mesma ideia dentro do site.
