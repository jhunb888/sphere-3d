<?php
defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager;
use Elementor\Icons_Manager;
use Elementor\Repeater;
use Elementor\Widget_Base;

class JBS3D_Widget extends Widget_Base {

	public function get_name() {
		return 'sphere3d';
	}

	public function get_title() {
		return 'Sphere 3D';
	}

	public function get_icon() {
		return 'eicon-globe';
	}

	public function get_categories() {
		return array( 'general' );
	}

	public function get_keywords() {
		return array( 'sphere', '3d', 'cloud', 'logo', 'skills' );
	}

	public function get_script_depends() {
		return array( 'sphere-3d' );
	}

	public function get_style_depends() {
		return array( 'sphere-3d' );
	}

	protected function register_controls() {
		$this->start_controls_section( 'content', array( 'label' => 'Sphere' ) );

		$this->add_control( 'source', array(
			'label'   => 'Items from',
			'type'    => Controls_Manager::SELECT,
			'default' => 'widget',
			'options' => array(
				'widget'   => 'This widget',
				'settings' => 'Settings > Sphere 3D',
			),
		) );

		$repeater = new Repeater();
		$repeater->add_control( 'label', array( 'label' => 'Label', 'type' => Controls_Manager::TEXT, 'default' => 'Item' ) );
		$repeater->add_control( 'link', array( 'label' => 'Link', 'type' => Controls_Manager::URL ) );
		$repeater->add_control( 'icon', array( 'label' => 'Icon', 'type' => Controls_Manager::ICONS ) );
		$repeater->add_control( 'image', array( 'label' => 'Image', 'type' => Controls_Manager::MEDIA ) );

		$this->add_control( 'items', array(
			'label'       => 'Items',
			'type'        => Controls_Manager::REPEATER,
			'fields'      => $repeater->get_controls(),
			'title_field' => '{{{ label }}}',
			'condition'   => array( 'source' => 'widget' ),
			'default'     => array(
				array( 'label' => 'WordPress' ),
				array( 'label' => 'SEO' ),
				array( 'label' => 'n8n' ),
				array( 'label' => 'PHP' ),
				array( 'label' => 'GA4' ),
				array( 'label' => 'Schema' ),
			),
		) );

		$this->add_control( 'size', array( 'label' => 'Largest size (px)', 'type' => Controls_Manager::NUMBER, 'description' => 'Empty uses Settings > Sphere 3D.', 'min' => 160, 'max' => 900 ) );
		$this->add_control( 'speed', array(
			'label'   => 'Speed',
			'type'    => Controls_Manager::SELECT,
			'default' => '',
			'options' => array( '' => 'As in Settings', 'off' => 'Still (drag to turn)', 'slow' => 'Slow', 'normal' => 'Normal', 'fast' => 'Fast' ),
		) );
		$this->add_control( 'color', array( 'label' => 'Text color', 'type' => Controls_Manager::COLOR, 'global' => array( 'active' => false ) ) );
		$this->add_control( 'bg', array( 'label' => 'Background color', 'type' => Controls_Manager::COLOR, 'global' => array( 'active' => false ), 'description' => 'Empty uses Settings > Sphere 3D.' ) );
		$this->add_control( 'logobg', array(
			'label'   => 'White backing behind logos',
			'type'    => Controls_Manager::SELECT,
			'default' => '',
			'options' => array( '' => 'As in Settings', 'yes' => 'Yes', 'no' => 'No' ),
		) );
		$this->add_control( 'text', array( 'label' => 'Text size (px)', 'type' => Controls_Manager::NUMBER, 'min' => 10, 'max' => 48 ) );
		$this->add_control( 'label', array( 'label' => 'Name for screen readers', 'type' => Controls_Manager::TEXT, 'default' => 'Skills and tools' ) );

		$this->end_controls_section();
	}

	protected function render() {
		echo jbs3d_safe( function () { // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in jbs3d_render().
			return $this->sphere_html();
		} );
	}

	private function sphere_html() {
		$s = $this->get_settings_for_display();

		if ( 'settings' === $s['source'] ) {
			$items      = jbs3d_saved_items();
			$s['count'] = jbs3d_options()['count'];
		} else {
			$items = array();
			foreach ( (array) $s['items'] as $row ) {
				$icon = '';
				if ( ! empty( $row['icon']['value'] ) ) {
					ob_start();
					Icons_Manager::render_icon( $row['icon'], array( 'aria-hidden' => 'true' ) );
					$icon = ob_get_clean();
				}
				$items[] = array(
					'label'   => $row['label'] ?? '',
					'url'     => $row['link']['url'] ?? '',
					'new_tab' => ! empty( $row['link']['is_external'] ),
					'image'   => $row['image']['url'] ?? '',
					'icon'    => $icon,
				);
			}
		}

		return jbs3d_render( $items, $s );
	}
}
