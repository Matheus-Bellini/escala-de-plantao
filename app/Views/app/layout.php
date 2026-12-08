<?php
/**
 * Tela única do sistema (SPA). O conteúdo fica separado em:
 *   template.html  -> marcação (HTML com {{ variaveis }} do dc-runtime)
 *   componente.js  -> lógica da tela (estado, cálculos da escala, ações)
 * O PHP só injeta a configuração (base da URL, página pedida e token CSRF).
 */
use App\Core\View;

$configJs = json_encode(
    array('base' => $base, 'pagina' => $pagina, 'csrf' => $csrf, 'suporte' => $suporte),
    JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE
);
$v = '?v=' . @filemtime(RAIZ . '/public/assets/js/escala-api.js');
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= View::e($nomeApp) ?></title>
<link rel="icon" href="<?= View::e($base) ?>/assets/images/favicon.ico" sizes="16x16">
<?php /* React e fontes ficam dentro do projeto (public/assets/vendor): não dependem de unpkg nem do Google */ ?>
<link rel="stylesheet" href="<?= View::e($base) ?>/assets/vendor/fontes.css">
<script>window.ESCALA = <?= $configJs ?>;</script>
<script src="<?= View::e($base) ?>/assets/vendor/react.production.min.js"></script>
<script src="<?= View::e($base) ?>/assets/vendor/react-dom.production.min.js"></script>
<script src="<?= View::e($base) ?>/assets/js/escala-api.js<?= $v ?>"></script>
<script src="<?= View::e($base) ?>/assets/js/support.js"></script>
</head>
<body>
<?= View::arquivo('app/template.html') ?>
<script type="text/x-dc" data-dc-script data-props="{&quot;requireLogin&quot;:{&quot;editor&quot;:&quot;boolean&quot;,&quot;default&quot;:true,&quot;tsType&quot;:&quot;boolean&quot;},&quot;theme&quot;:{&quot;editor&quot;:&quot;enum&quot;,&quot;options&quot;:[&quot;dark&quot;,&quot;light&quot;],&quot;default&quot;:&quot;dark&quot;,&quot;tsType&quot;:&quot;string&quot;},&quot;role&quot;:{&quot;editor&quot;:&quot;enum&quot;,&quot;options&quot;:[&quot;admin&quot;,&quot;plantonista&quot;,&quot;colaborador&quot;],&quot;default&quot;:&quot;admin&quot;,&quot;tsType&quot;:&quot;string&quot;},&quot;startPage&quot;:{&quot;editor&quot;:&quot;enum&quot;,&quot;options&quot;:[&quot;dashboard&quot;,&quot;inicio&quot;,&quot;consulta&quot;,&quot;escala&quot;,&quot;registros&quot;,&quot;relatorios&quot;,&quot;equipe&quot;,&quot;perfil&quot;],&quot;default&quot;:&quot;dashboard&quot;,&quot;tsType&quot;:&quot;string&quot;},&quot;ambientGlow&quot;:{&quot;editor&quot;:&quot;boolean&quot;,&quot;default&quot;:true,&quot;tsType&quot;:&quot;boolean&quot;},&quot;motion&quot;:{&quot;editor&quot;:&quot;boolean&quot;,&quot;default&quot;:true,&quot;tsType&quot;:&quot;boolean&quot;}}">
<?= View::arquivo('app/componente.js') ?>
</script>
</body>
</html>
