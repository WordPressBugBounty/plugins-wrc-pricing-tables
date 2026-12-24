<?php
/**
 * Plugin Guideline - Admin Guide Page
 * 
 * @package WRC Pricing Tables v2.8.0 - 24 December, 2026
 * @link https://www.realwebcare.com/
 */
if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly.
}

if (!class_exists('WRCPT_Guide')) {
    class WRCPT_Guide
    {
        private static $instance;

		/**
         * Constructor – private to enforce singleton
         */
        public function __construct()
        {
			$this->render_guide_page();
        }

        /**
         * Public static method to retrieve the singleton instance.
         */
        public static function get_instances()
        {
            if (self::$instance) {
                return self::$instance;
            }

            self::$instance = new self();

            return self::$instance;
        }

		/**
         * Main render method – called from admin menu callback
         */
        public function render_guide_page() {
            ?>
            <div class="wrap">
                <?php $this->render_main_content(); ?>
                <?php 
                /* Sidebar */
				WRCPT_Admin_Sidebar::get_instances()->render_guide_sidebar(true, true, true);
                ?>
            </div>
            <?php
        }

		/**
         * Main content wrapper
         */
        protected function render_main_content() {
            ?>
            <div class="postbox-container wrcpt-guide" style="width:65%;">
                <h2 class="main-header"><?php esc_html_e( 'Pricing Table Guide', 'wrc-pricing-tables' ); ?></h2>

                <div class="wrcusage-maincontent">

                    <?php $this->render_welcome_section(); ?>
                    <?php $this->render_documentation_section(); ?>
                    <?php $this->render_code_usage_section(); ?>
                    <?php $this->render_page_builders_usage_section(); ?>
                    <?php $this->render_pro_upgrade_banner(); ?>

                </div><!-- .wrcusage-maincontent -->
            </div><!-- .postbox-container -->
            <?php
        }

		/**
		 * Renders the welcome section in the plugin admin page, including
         * the getting started video and instructions for new users.
         * 
		 * @return void
		 */
		protected function render_welcome_section() {
            ?>
            <div id="poststuff">
                <div class="postbox">
                    <h3><?php esc_html_e( 'Welcome to WRC Pricing Tables', 'wrc-pricing-tables' ); ?></h3>
                    <div class="inside">
                        <p><?php esc_html_e( 'We recommend you watch this 7 minutes getting started video, and then try to create your first pricing table using various pricing table options.', 'wrc-pricing-tables' ); ?></p>
                        <div class="getting-started_video">
                            <iframe width="620" height="350" src="https://www.youtube-nocookie.com/embed/--th9eLIAH4" 
                                    title="<?php esc_attr_e( 'WRC Pricing Tables Getting Started Video', 'wrc-pricing-tables' ); ?>"
                                    frameborder="0" 
                                    allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" 
                                    allowfullscreen>
                            </iframe>
                        </div>
                    </div>
                </div>
            </div>
            <?php
        }

		/**
		 * Clickable call-to-action that opens the plugin documentation in a new tab
         * 
		 * @return void
		 */
		protected function render_documentation_section() {
            ?>
            <div id="poststuff">
                <div class="postbox">
                    <h3><?php esc_html_e( 'Documentation', 'wrc-pricing-tables' ); ?>:</h3>
                    <div class="inside">
                        <p style="margin:0 0 6px 0; font-weight:600;"><?php esc_html_e( 'Need help setting up your pricing table?', 'wrc-pricing-tables' ); ?></p>
                        <p>
                            <?php
                            echo wp_kses(
                                __( 'Read the step-by-step documentation to learn how to create and customize pricing tables with <strong>WRC Pricing Tables</strong>.', 'wrc-pricing-tables' ),
                                array( 'strong' => array() )
                            );
                            ?>
                        </p>
                        <a href="https://www.realwebcare.com/plugin/wrc-pricing-tables-free/" target="_blank" rel="noopener noreferrer" class="wrcpt_docs"><?php esc_html_e( 'View Documentation', 'wrc-pricing-tables' ); ?></a>
                    </div>
                </div>
            </div>
            <?php
        }

		/**
		 * Renders an editable section on the plugin admin page with a title,
         * content paragraph, optional ordered list items, and a closing paragraph.
         * 
		 * @param mixed $title      The section title.
		 * @param mixed $content    The main content of the section.
		 * @param mixed $closing    The closing paragraph of the section.
         * @param mixed $list_items Optional array of list items to display as an ordered list.
         * 
		 * @return void
		 */
		protected function render_edit_section( $title, $content, $closing, $list_items = array() ) {
            ?>
            <div class="postbox">
                <h3><?php echo esc_html( $title ); ?></h3>
                <div class="inside">
                    <p><?php echo wp_kses( $content, array( 'strong' => array() ) ); ?></p>

                    <?php if ( ! empty( $list_items ) ) : ?>
                        <ol>
                            <?php foreach ( $list_items as $item ) : ?>
                                <li><?php echo wp_kses( $item, array( 'strong' => array(), 'pre' => array(), 'code' => array(), 'span' => array( 'class' => array() ) ) ); ?></li>
                            <?php endforeach; ?>
                        </ol>
                    <?php endif; ?>

                    <p><?php echo wp_kses( $closing, array( 'strong' => array() ) ); ?></p>
                </div>
            </div>
            <?php
        }

		/**
		 * Renders the "Code Usage Instruction" section in the plugin admin page,
         * providing step-by-step guidance on how to insert a pricing table shortcode
         * into a WordPress post or page.
         * 
		 * @return void
		 */
		protected function render_code_usage_section() {
            $title   = __( 'Code Usage Instruction', 'wrc-pricing-tables' );
            $content = __( 'To display a pricing table shortcode in a WordPress post or page, you need to access the post or page editor in the WordPress dashboard. Here\'s how:', 'wrc-pricing-tables' );

            $items = array(
                __( 'Go to Posts or Pages, depending on where you want to display the pricing table.', 'wrc-pricing-tables' ),
                __( 'Either create a new post or page, or edit an existing one.', 'wrc-pricing-tables' ),
                __( 'Locate the spot in the post or page where you want to display the pricing table.', 'wrc-pricing-tables' ),
                __( 'Paste the following shortcode into the editor:', 'wrc-pricing-tables' ),
                __( '<pre><code>[wrc-pricing-table <span class="wrcpt-built_in">id</span>=<span class="wrcpt-string">"SHORTCODE_ID"</span>]</code></pre>', 'wrc-pricing-tables' ),
                __( 'Replace <strong>SHORTCODE_ID</strong> with the actual id of the pricing table that you want to display.', 'wrc-pricing-tables' ),
                __( 'Save or publish the post or page.', 'wrc-pricing-tables' ),
            );

            $closing = __( 'Once you\'ve saved or published the post or page, the pricing table shortcode will be processed and the pricing table will be displayed on the front end of your site.', 'wrc-pricing-tables' );

            $this->render_edit_section( $title, $content, $closing, $items );
        }

		/**
		 * Renders usage instructions for the Elementor Widget and Gutenberg Block.
		 *
		 * @return void
		 */
		protected function render_page_builders_usage_section(): void {
            $elementor_title   = __( 'Using with Elementor (Widget)', 'wrc-pricing-tables' );
            $elementor_content = __( 'Display any saved pricing table visually inside Elementor with live preview:', 'wrc-pricing-tables' );
            $elementor_items   = array(
                __( 'Open your page or template in the <strong>Elementor</strong> editor.', 'wrc-pricing-tables' ),
                __( 'In the left widgets panel, search for <strong>WRC Pricing Table</strong>.', 'wrc-pricing-tables' ),
                __( 'Drag and drop the <strong>WRC Pricing Table</strong> widget onto your page canvas.', 'wrc-pricing-tables' ),
                __( 'Choose your desired table from the <strong>Select Pricing Table</strong> dropdown in the widget settings panel.', 'wrc-pricing-tables' ),
                __( 'Click <strong>Publish</strong> or <strong>Update</strong> to save your page.', 'wrc-pricing-tables' ),
            );
            $elementor_closing = __( 'Your selected pricing table renders immediately inside the Elementor preview canvas and on the live page.', 'wrc-pricing-tables' );

            $this->render_edit_section( $elementor_title, $elementor_content, $elementor_closing, $elementor_items );

            $gutenberg_title   = __( 'Using with Gutenberg (Block Editor)', 'wrc-pricing-tables' );
            $gutenberg_content = __( 'Insert and preview pricing tables natively in the WordPress Block Editor:', 'wrc-pricing-tables' );
            $gutenberg_items   = array(
                __( 'Open any post or page in the WordPress <strong>Block Editor</strong>.', 'wrc-pricing-tables' ),
                __( 'Click the <strong>+</strong> (Add Block) button where you want the pricing table to appear.', 'wrc-pricing-tables' ),
                __( 'Search for <strong>WRC Pricing Table</strong> and click to insert the block.', 'wrc-pricing-tables' ),
                __( 'Select a saved pricing table from the inline dropdown (or from the <strong>Block Settings</strong> sidebar on the right) to preview it live.', 'wrc-pricing-tables' ),
                __( 'Click <strong>Save</strong> or <strong>Publish</strong>.', 'wrc-pricing-tables' ),
            );
            $gutenberg_closing = __( 'You can switch between saved pricing tables anytime from the right-hand Block Settings sidebar.', 'wrc-pricing-tables' );

            $this->render_edit_section( $gutenberg_title, $gutenberg_content, $gutenberg_closing, $gutenberg_items );
        }

		/**
		 * Renders the elevated Pro Upgrade Banner at the bottom of the Guide page.
		 *
		 * @return void
		 */
		protected function render_pro_upgrade_banner(): void {
            ?>
            <div class="wrcpt-guide-pro-banner">
                <div class="wrcpt-guide-pro-body">
                    <span class="wrcpt-guide-pro-badge"><?php esc_html_e( 'ULTIMATE PRO', 'wrc-pricing-tables' ); ?></span>
                    <h3><?php esc_html_e( 'Take Your Conversions Further with WRC Pricing Tables Ultimate', 'wrc-pricing-tables' ); ?></h3>
                    <p><?php esc_html_e( 'Unlock advanced conversion tools, instant templates, and time-saving workflows built for growing businesses and agencies.', 'wrc-pricing-tables' ); ?></p>
                    <ul class="wrcpt-guide-pro-list">
                        <li><span class="dashicons dashicons-yes-alt" aria-hidden="true"></span><?php esc_html_e( '60+ Ready-Made Templates', 'wrc-pricing-tables' ); ?></li>
                        <li><span class="dashicons dashicons-yes-alt" aria-hidden="true"></span><?php esc_html_e( 'Monthly / Yearly Pricing Toggles', 'wrc-pricing-tables' ); ?></li>
                        <li><span class="dashicons dashicons-yes-alt" aria-hidden="true"></span><?php esc_html_e( 'Feature Categorization & HTML', 'wrc-pricing-tables' ); ?></li>
                        <li><span class="dashicons dashicons-yes-alt" aria-hidden="true"></span><?php esc_html_e( 'Customer Star Ratings', 'wrc-pricing-tables' ); ?></li>
                        <li><span class="dashicons dashicons-yes-alt" aria-hidden="true"></span><?php esc_html_e( 'PayPal Button Integration', 'wrc-pricing-tables' ); ?></li>
                        <li><span class="dashicons dashicons-yes-alt" aria-hidden="true"></span><?php esc_html_e( 'One-Click Copy & Import / Export', 'wrc-pricing-tables' ); ?></li>
                    </ul>
                </div>
                <div class="wrcpt-guide-pro-action">
                    <a href="<?php echo esc_url( 'https://www.realwebcare.com/item/wordpress-responsive-pricing-table-ultimate/' ); ?>" target="_blank" rel="noopener noreferrer" class="wrcpt-guide-pro-btn">
                        <span><?php esc_html_e( 'Upgrade Now', 'wrc-pricing-tables' ); ?></span>
                        <span class="dashicons dashicons-arrow-right-alt2" aria-hidden="true"></span>
                    </a>
                </div>
            </div>
            <?php
        }
	}
}

WRCPT_Guide::get_instances();
