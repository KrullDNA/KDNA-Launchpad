<?php
/**
 * Elementor widget: Launchpad Status.
 *
 * A badge that says where the round is up to, and changes by itself with the
 * round dates in Launchpad > Rounds:
 * - while a round is open: "Applications now open"
 * - before the next round: "Applications open on 1 January 2027"
 * - with no round open or scheduled: the closed wording (or nothing)
 *
 * Built for Elementor's Atomic (optimised markup) mode: one wrapper div, and no
 * CSS relying on .elementor-widget-container.
 *
 * @package KDNA_Launchpad
 */

// Stop anyone loading this file directly in a browser.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Elementor\Controls_Manager;
use Elementor\Group_Control_Background;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Typography;
use Elementor\Plugin;
use Elementor\Widget_Base;

/**
 * The Launchpad Status widget.
 */
class KDNA_Launchpad_Status_Widget extends Widget_Base {

	/**
	 * Widget name used by Elementor.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'kdna-launchpad-status';
	}

	/**
	 * Widget title shown in the panel.
	 *
	 * @return string
	 */
	public function get_title() {
		return esc_html__( 'Launchpad Status', 'kdna-launchpad' );
	}

	/**
	 * Widget icon shown in the panel.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-button';
	}

	/**
	 * Puts the widget in the KDNA Tools category.
	 *
	 * @return string[]
	 */
	public function get_categories() {
		return array( 'kdna-tools' );
	}

	/**
	 * Search words for the widget panel.
	 *
	 * @return string[]
	 */
	public function get_keywords() {
		return array( 'launchpad', 'status', 'open', 'badge', 'kdna', 'applications' );
	}

	/**
	 * Front-end style this widget needs.
	 *
	 * @return string[]
	 */
	public function get_style_depends() {
		return array( 'kdna-launchpad' );
	}

	/**
	 * Front-end script, for a live {time_left}.
	 *
	 * @return string[]
	 */
	public function get_script_depends() {
		return array( 'kdna-launchpad' );
	}

	/**
	 * No inner wrapper div when Elementor's optimised markup is on.
	 *
	 * @return bool
	 */
	public function has_widget_inner_wrapper(): bool {
		if ( ! isset( Plugin::$instance->experiments ) || ! method_exists( Plugin::$instance->experiments, 'is_feature_active' ) ) {
			return true;
		}

		return ! Plugin::$instance->experiments->is_feature_active( 'e_optimized_markup' );
	}

	/**
	 * The wording depends on the round dates, so Elementor mustn't cache it.
	 *
	 * @return bool
	 */
	protected function is_dynamic_content(): bool {
		return true;
	}

	/**
	 * Adds the widget's settings.
	 */
	protected function register_controls() {
		$defaults = KDNA_Launchpad_Tags::status_defaults();

		/*
		 * Content
		 */
		$this->start_controls_section(
			'section_status',
			array(
				'label' => esc_html__( 'Launchpad Status', 'kdna-launchpad' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'preview_state',
			array(
				'label'       => esc_html__( 'Preview state (editor only)', 'kdna-launchpad' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => KDNA_Launchpad_Frontend::PREVIEW_OPEN,
				'options'     => array(
					KDNA_Launchpad_Frontend::PREVIEW_OPEN => esc_html__( 'Open', 'kdna-launchpad' ),
					KDNA_Launchpad_Frontend::PREVIEW_CLOSED_NEXT => esc_html__( 'Next round scheduled', 'kdna-launchpad' ),
					KDNA_Launchpad_Frontend::PREVIEW_CLOSED_NONE => esc_html__( 'Closed, nothing scheduled', 'kdna-launchpad' ),
				),
				'description' => esc_html__( 'Choose a state to style it here. The live site always shows the real state of your rounds, and changes by itself when a round opens or closes.', 'kdna-launchpad' ),
			)
		);

		$this->add_control(
			'open_text',
			array(
				'label'       => esc_html__( 'While a round is open', 'kdna-launchpad' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => $defaults['open'],
				'label_block' => true,
				'separator'   => 'before',
				'description' => esc_html__( 'Tags: {round}, {close_date}, {time_left}', 'kdna-launchpad' ),
			)
		);

		$this->add_control(
			'upcoming_text',
			array(
				'label'       => esc_html__( 'Before the next round opens', 'kdna-launchpad' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => $defaults['upcoming'],
				'label_block' => true,
				'description' => esc_html__( 'Tags: {next_open_date}, {next_round}', 'kdna-launchpad' ),
			)
		);

		$this->add_control(
			'closed_text',
			array(
				'label'       => esc_html__( 'When no round is scheduled', 'kdna-launchpad' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => $defaults['closed'],
				'label_block' => true,
				'description' => esc_html__( 'Leave blank to hide the badge until the next round is set up.', 'kdna-launchpad' ),
			)
		);

		$this->add_control(
			'link',
			array(
				'label'       => esc_html__( 'Link (optional)', 'kdna-launchpad' ),
				'type'        => Controls_Manager::URL,
				'placeholder' => '#apply',
				'separator'   => 'before',
				'description' => esc_html__( 'For example, #apply to glide down to the section with the CSS ID "apply".', 'kdna-launchpad' ),
			)
		);

		$this->add_responsive_control(
			'scroll_offset',
			array(
				'label'       => esc_html__( 'Scroll offset (px)', 'kdna-launchpad' ),
				'type'        => Controls_Manager::NUMBER,
				'min'         => 0,
				'max'         => 400,
				'selectors'   => array(
					'{{WRAPPER}} .kdna-launchpad-status-wrap' => '--kdna-launchpad-scroll-offset: {{VALUE}};',
				),
				'description' => esc_html__( 'Links to a section on the same page scroll smoothly. This is the gap left above the section when it arrives, for example the height of a sticky header. Set it for each device with the device icon.', 'kdna-launchpad' ),
			)
		);

		$this->end_controls_section();

		/*
		 * Style
		 */
		$selector = '{{WRAPPER}} .kdna-launchpad-status';

		$this->start_controls_section(
			'section_style_status',
			array(
				'label' => esc_html__( 'Badge', 'kdna-launchpad' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_responsive_control(
			'align',
			array(
				'label'     => esc_html__( 'Alignment', 'kdna-launchpad' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => array(
					'left'   => array(
						'title' => esc_html__( 'Left', 'kdna-launchpad' ),
						'icon'  => 'eicon-text-align-left',
					),
					'center' => array(
						'title' => esc_html__( 'Centre', 'kdna-launchpad' ),
						'icon'  => 'eicon-text-align-center',
					),
					'right'  => array(
						'title' => esc_html__( 'Right', 'kdna-launchpad' ),
						'icon'  => 'eicon-text-align-right',
					),
				),
				'selectors' => array(
					'{{WRAPPER}} .kdna-launchpad-status-wrap' => 'text-align: {{VALUE}};',
				),
			)
		);

		$this->add_responsive_control(
			'full_width',
			array(
				'label'        => esc_html__( 'Full width', 'kdna-launchpad' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => esc_html__( 'Yes', 'kdna-launchpad' ),
				'label_off'    => esc_html__( 'No', 'kdna-launchpad' ),
				'return_value' => 'block',
				'selectors'    => array(
					$selector => 'display: {{VALUE}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'typography',
				'selector' => $selector,
			)
		);

		$this->start_controls_tabs( 'tabs_status' );

		$this->start_controls_tab(
			'tab_status_normal',
			array( 'label' => esc_html__( 'Normal', 'kdna-launchpad' ) )
		);

		$this->add_control(
			'text_colour',
			array(
				'label'     => esc_html__( 'Text colour', 'kdna-launchpad' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					$selector => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Background::get_type(),
			array(
				'name'     => 'background',
				'types'    => array( 'classic', 'gradient' ),
				'selector' => $selector,
			)
		);

		$this->end_controls_tab();

		$this->start_controls_tab(
			'tab_status_hover',
			array( 'label' => esc_html__( 'Hover (with a link)', 'kdna-launchpad' ) )
		);

		$this->add_control(
			'text_colour_hover',
			array(
				'label'     => esc_html__( 'Text colour', 'kdna-launchpad' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} a.kdna-launchpad-status:hover' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Background::get_type(),
			array(
				'name'     => 'background_hover',
				'types'    => array( 'classic', 'gradient' ),
				'selector' => '{{WRAPPER}} a.kdna-launchpad-status:hover',
			)
		);

		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'      => 'border',
				'selector'  => $selector,
				'separator' => 'before',
			)
		);

		$this->add_responsive_control(
			'radius',
			array(
				'label'      => esc_html__( 'Border radius', 'kdna-launchpad' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%', 'em', 'rem' ),
				'selectors'  => array(
					$selector => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'padding',
			array(
				'label'      => esc_html__( 'Padding', 'kdna-launchpad' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%', 'em', 'rem' ),
				'selectors'  => array(
					$selector => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'shadow',
				'selector' => $selector,
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Prints the badge in one wrapper div, or nothing when the wording for the current state is blank.
	 */
	protected function render() {
		$settings = $this->get_settings_for_display();
		$url      = isset( $settings['link']['url'] ) ? trim( (string) $settings['link']['url'] ) : '';

		$badge = KDNA_Launchpad_Tags::status_html(
			array(
				'open'     => isset( $settings['open_text'] ) ? $settings['open_text'] : '',
				'upcoming' => isset( $settings['upcoming_text'] ) ? $settings['upcoming_text'] : '',
				'closed'   => isset( $settings['closed_text'] ) ? $settings['closed_text'] : '',
			),
			self::is_editor() && ! empty( $settings['preview_state'] ) ? $settings['preview_state'] : null,
			'' !== $url ? 'a' : 'span',
			$url
		);

		if ( '' === $badge ) {
			return;
		}

		echo '<div class="kdna-launchpad-status-wrap">' . $badge . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in status_html().
	}

	/**
	 * True inside the Elementor editor or its preview, where the preview state applies.
	 *
	 * @return bool
	 */
	private static function is_editor() {
		$plugin = Plugin::$instance;

		$editing    = isset( $plugin->editor ) && method_exists( $plugin->editor, 'is_edit_mode' ) && $plugin->editor->is_edit_mode();
		$previewing = isset( $plugin->preview ) && method_exists( $plugin->preview, 'is_preview_mode' ) && $plugin->preview->is_preview_mode();

		return $editing || $previewing;
	}
}
