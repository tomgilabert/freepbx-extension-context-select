<?php
// vim: set ai ts=4 sw=4 ft=php:
namespace FreePBX\modules;

/**
 * Contextselect
 *
 * Convierte el campo "Context" (devinfo_context) de las páginas de
 * extensiones / dispositivos / usuarios (pestaña Advanced) en un
 * desplegable (<select>) con opciones personalizadas.
 *
 * NO modifica ningún archivo del módulo core: actúa sobre el objeto
 * $currentcomponent en memoria justo antes de renderizar la página.
 * Por eso el cambio NO se pierde al actualizar FreePBX.
 */
class Contextselect extends \FreePBX_Helpers implements \BMO {

	/*
	 * ============================================================
	 *  EDITA AQUÍ TUS 4 OPCIONES DE CONTEXTO
	 *  (valor tal y como quedará guardado en Asterisk)
	 * ============================================================
	 */
	private $contextOptions = array(
		'nacionals-mobils',
		'internes',
		'cost',
		'internacionals',
		'super-cost-addicional',
		'from-internal',
		'noidentificat',
	);

	public function install() {
		// Refresca la caché de hooks para que myGuiHooks() se registre ya.
		try {
			$this->FreePBX->Hooks->updateBMOHooks();
		} catch (\Exception $e) {
			// No es crítico: fwconsole también la refresca al instalar/activar.
		}
	}

	public function uninstall() {
		// Nada que limpiar: no se ha tocado ningún archivo ni tabla.
	}

	/**
	 * Enganchamos las páginas del módulo "core"
	 * (extensions, devices, users, trunks... se filtra en doGuiHook).
	 */
	public function myGuiHooks() {
		return array('core');
	}

	/**
	 * Se ejecuta tras construirse los campos del formulario y antes de
	 * renderizarlo. Sustituimos el textbox devinfo_context por un select.
	 */
	public function doGuiHook($currentcomponent, $thispage = null) {
		$display = isset($_REQUEST['display']) ? $_REQUEST['display'] : '';
		if (!in_array($display, array('extensions', 'devices', 'users'), true)) {
			return;
		}
		try {
			$this->replaceContextField($currentcomponent);
		} catch (\Exception $e) {
			// Fail-safe: si una futura versión de FreePBX cambia la
			// estructura interna, la página sigue funcionando y el
			// campo simplemente vuelve a ser un cuadro de texto.
			if (function_exists('freepbx_log')) {
				freepbx_log(FPBX_LOG_WARNING, 'contextselect: ' . $e->getMessage());
			}
		}
	}

	private function replaceContextField($currentcomponent) {
		if (!is_object($currentcomponent)) {
			return;
		}

		// guielems_middle es "protected": accedemos por reflexión.
		$prop = new \ReflectionProperty('component', 'guielems_middle');
		$prop->setAccessible(true);
		$middle = $prop->getValue($currentcomponent);
		if (!is_array($middle)) {
			return;
		}

		$replaced = false;
		foreach ($middle as $category => $sections) {
			if (!is_array($sections)) {
				continue;
			}
			foreach ($sections as $section => $orders) {
				if (!is_array($orders)) {
					continue;
				}
				foreach ($orders as $order => $elements) {
					if (!is_array($elements)) {
						continue;
					}
					foreach ($elements as $idx => $elem) {
						if (!is_object($elem) || !method_exists($elem, 'get')) {
							continue;
						}
						if ($elem->get('_elemname') !== 'devinfo_context') {
							continue;
						}
						if ($elem->get('type') !== 'textbox') {
							// Ya es un select (u otra cosa): no tocar.
							continue;
						}

						$data    = method_exists($elem, 'getAllRawData') ? $elem->getAllRawData() : array();
						$current = isset($data['currentvalue']) ? $data['currentvalue'] : '';
						$prompt  = isset($data['prompttext'])   ? $data['prompttext']   : _('Context');
						$help    = isset($data['helptext'])     ? $data['helptext']     : '';

						// Si la extensión tiene un contexto que no está en
						// nuestra lista, lo añadimos al principio para no
						// perderlo al guardar.
						$values = $this->contextOptions;
						if ($current !== '' && !in_array($current, $values, true)) {
							array_unshift($values, $current);
						}

						$opts = array();
						foreach ($values as $v) {
							$opts[] = array('value' => $v, 'text' => $v);
						}

						// Sustituimos el elemento en su misma posición:
						// conserva pestaña (Advanced), sección y orden.
						$middle[$category][$section][$order][$idx] = new \gui_selectbox(
							'devinfo_context',
							$opts,
							$current,
							$prompt,
							$help,
							false // sin opción vacía
						);
						$replaced = true;
					}
				}
			}
		}

		if ($replaced) {
			$prop->setValue($currentcomponent, $middle);
		}
	}
}
