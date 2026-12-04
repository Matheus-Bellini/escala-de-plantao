<?php use App\Core\View; ?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= View::e($status) ?> · Escala de Plantão</title>
<style>
  body{margin:0;min-height:100vh;display:grid;place-items:center;background:#060B0A;color:#ECEEF4;font-family:system-ui,-apple-system,Segoe UI,sans-serif}
  .c{max-width:420px;padding:32px;text-align:center}
  .n{font-size:64px;font-weight:700;color:oklch(0.72 0.15 158);letter-spacing:-0.04em}
  p{color:#A0ABA6;line-height:1.5}
  a{display:inline-block;margin-top:12px;padding:11px 18px;border-radius:12px;background:linear-gradient(135deg,oklch(0.6 0.15 158),oklch(0.52 0.12 172));color:#fff;text-decoration:none;font-weight:600}
</style>
</head>
<body>
<div class="c">
  <div class="n"><?= View::e($status) ?></div>
  <p><?= View::e($mensagem) ?></p>
  <a href="<?= View::e($base) ?>/">Voltar para o início</a>
</div>
</body>
</html>
