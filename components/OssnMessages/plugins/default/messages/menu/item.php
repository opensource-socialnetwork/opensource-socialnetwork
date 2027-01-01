<?php
if(!empty($params['menu'])) {
	foreach($params['menu'] as $key => $item) {
		$item        = $item[0];
		$menu_params = array();
		if(isset($item['params']) && is_array($item['params'])) {
			$menu_params = $item['params'];
		}

		$class = 'dropdown-item ossn-message-' . $key;
		if(isset($menu_params['class']) && $menu_params['class'] !== '') {
			$class .= ' ' . trim($menu_params['class']);
		}
		$menu_params['class'] = $class;

		$args  = ossn_args($menu_params);
		$label = isset($item['text']) ? $item['text'] : ossn_print($key);
		?>
		<li>
			<button type="button"<?php echo $args ? ' ' . $args : ''; ?>>
				<i class="<?php echo $item['icon']; ?> me-2" aria-hidden="true"></i><?php echo $label; ?>
			</button>
		</li>
		<?php
	}
}