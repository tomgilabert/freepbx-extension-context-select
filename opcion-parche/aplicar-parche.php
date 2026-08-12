#!/usr/bin/env php
<?php
/**
 * aplicar-parche.php — Convierte el campo "Context" de FreePBX en un <select>.
 *
 * Modifica UNA línea de:
 *   admin/modules/core/functions.inc/drivers/Sip.class.php
 * (el driver del que heredan tanto chan_sip como chan_pjsip).
 *
 * Es IDEMPOTENTE y seguro de ejecutar tras cada actualización del módulo
 * core: si el parche ya está aplicado, no hace nada.
 *
 * Uso:
 *   php aplicar-parche.php           → aplica el parche (si falta)
 *   php aplicar-parche.php --revert  → revierte el parche
 *   php aplicar-parche.php --check   → solo informa del estado
 *
 * Para conservarlo tras actualizar FreePBX, añádelo al cron de root:
 *   */5 * * * * php /ruta/a/aplicar-parche.php >/dev/null 2>&1
 */

// ===== EDITA AQUÍ TUS 4 OPCIONES DE CONTEXTO =====
$OPCIONES = array('from-internal', 'from-pstn', 'mi-contexto-1', 'mi-contexto-2');

// Ruta al archivo del driver SIP del módulo core:
$FILE = '/var/www/html/admin/modules/core/functions.inc/drivers/Sip.class.php';

// ---------------------------------------------------------------
$MARCADOR_INI = '// [CONTEXT-SELECT-PATCH-INI]';
$MARCADOR_FIN = '// [CONTEXT-SELECT-PATCH-FIN]';

$ORIGINAL = "\$tmparr['context'] = array('prompttext' => _('Context'), 'value' => 'from-internal', 'tt' => \$tt, 'level' => 1);";

$revert = in_array('--revert', $argv, true);
$check  = in_array('--check',  $argv, true);

if (!is_readable($FILE)) {
	fwrite(STDERR, "ERROR: no se puede leer $FILE\n");
	exit(1);
}
$code = file_get_contents($FILE);

$aplicado = strpos($code, $MARCADOR_INI) !== false;

if ($check) {
	echo $aplicado ? "Parche APLICADO\n" : "Parche NO aplicado\n";
	exit($aplicado ? 0 : 1);
}

if ($revert) {
	if (!$aplicado) {
		echo "Nada que revertir: el parche no está aplicado.\n";
		exit(0);
	}
	$patron = '/' . preg_quote($MARCADOR_INI, '/') . '.*?' . preg_quote($MARCADOR_FIN, '/') . '/s';
	$nuevo  = preg_replace($patron, $ORIGINAL, $code, 1, $n);
	if ($n !== 1 || $nuevo === null) {
		fwrite(STDERR, "ERROR: no se encontró el bloque del parche completo.\n");
		exit(1);
	}
	file_put_contents($FILE, $nuevo);
	echo "Parche revertido. El campo Context vuelve a ser un textbox.\n";
	exit(0);
}

// Aplicar
if ($aplicado) {
	echo "El parche ya estaba aplicado. Nada que hacer.\n";
	exit(0);
}

$lista = '';
foreach ($OPCIONES as $o) {
	$lista .= "array('value' => '$o', 'text' => '$o'), ";
}
$lista = rtrim($lista, ', ');

$bloque = $MARCADOR_INI . "\n\t\t"
	. "\$cs_opts = array($lista);\n\t\t"
	. "\$tmparr['context'] = array('prompttext' => _('Context'), 'value' => 'from-internal', 'tt' => \$tt, 'level' => 1, 'select' => \$cs_opts);\n\t\t"
	. $MARCADOR_FIN;

$nuevo = str_replace($ORIGINAL, $bloque, $code, $n);

if ($n !== 1) {
	fwrite(STDERR, "ERROR: no se encontró la línea original del campo context.\n");
	fwrite(STDERR, "Es posible que esta versión de FreePBX haya cambiado el código;\n");
	fwrite(STDERR, "revisa manualmente $FILE\n");
	exit(1);
}

if (file_put_contents($FILE, $nuevo) === false) {
	fwrite(STDERR, "ERROR: no se pudo escribir $FILE\n");
	exit(1);
}

echo "Parche aplicado correctamente.\n";
echo "Recuerda: tras actualizar el módulo core vuelve a ejecutar este script\n";
echo "(o déjalo en cron para que se re-aplique solo).\n";
exit(0);
