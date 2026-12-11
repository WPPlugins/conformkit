<?php
/**
 * ACSD - Elementor widget (free): the "Withdraw from contract here" link, for footers built in Elementor.
 * Loaded only from elementor/widgets/register. Native controls only.
 *
 * @package ConformKit
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Widget_Base;

/**
 * ACSD - Same output as [conformkit_withdrawal_link].
 */
class ConformKit_Elementor_Withdrawal_Link extends Widget_Base {

	/**
	 * @return string
	 */
	public function get_name() {
		return 'conformkit-withdrawal-link';
	}

	/**
	 * @return string
	 */
	public function get_title() {
		return esc_html__( 'Withdrawal link', 'conformkit' );
	}

	/**
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-link';
	}

	/**
	 * @return array<int,string>
	 */
	public function get_categories() {
		return array( 'conformkit' );
	}

	/**
	 * @return array<int,string>
	 */
	public function get_keywords() {
		return array( 'conformkit', 'withdrawal', 'withdraw', 'retragere', 'contract' );
	}

	/**
	 * @return void
	 */
	protected function register_controls() {
		$this->start_controls_section( 'ck_content', array( 'label' => esc_html__( 'Withdrawal link', 'conformkit' ) ) );
		$this->add_control(
			'ck_info',
			array(
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => esc_html__( 'Shows "Withdraw from contract here" (official wording, in the language of the notice), linked to the withdrawal page set under ConformKit. If you place it here, turn off its footer switch there so it does not appear twice.', 'conformkit' ),
				'content_classes' => 'elementor-descriptor',
			)
		);
		$options = array();
		foreach ( array( 'left', 'center', 'right' ) as $a ) {
			$options[ $a ] = array(
				'title' => ucfirst( $a ),
				'icon'  => 'eicon-text-align-' . $a,
			);
		}
		$this->add_responsive_control(
			'ck_align',
			array(
				'label'     => esc_html__( 'Alignment', 'conformkit' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => $options,
				'selectors' => array( '{{WRAPPER}} .conformkit-withdrawal-link' => 'text-align: {{VALUE}};' ),
			)
		);
		$this->end_controls_section();

		$this->start_controls_section(
			'ck_style',
			array(
				'label' => esc_html__( 'Link', 'conformkit' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'ck_typo',
				'selector' => '{{WRAPPER}} .conformkit-withdrawal-link a',
			)
		);
		$this->add_control(
			'ck_color',
			array(
				'label'     => esc_html__( 'Colour', 'conformkit' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .conformkit-withdrawal-link a' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'ck_hover',
			array(
				'label'     => esc_html__( 'Hover colour', 'conformkit' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .conformkit-withdrawal-link a:hover, {{WRAPPER}} .conformkit-withdrawal-link a:focus' => 'color: {{VALUE}};' ),
			)
		);
		$this->end_controls_section();
	}

	/**
	 * @return void
	 */
	protected function render() {
		$html = ConformKit_Withdrawal::link_html();
		if ( '' === $html && \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
			$html = '<p style="padding:12px;border:1px dashed #999;">' . esc_html__( 'Turn on the withdrawal button and choose its page under ConformKit to show the link.', 'conformkit' ) . '</p>';
		}
		echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in link_html().
	}
}
