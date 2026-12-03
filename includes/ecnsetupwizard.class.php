<?php
/**
 * First-run setup wizard: pick a calendar, a date range and a design with a live preview, say which email tool is
 * used, then copy the newsletter.
 *
 * Calendars come from ECNCalendarFeedFactory, so any calendar added there (including Pro's) shows up here.
 *
 * @since [version]
 */
if ( ! class_exists( 'ECNSetupWizard' ) ) {
    class ECNSetupWizard {

        const PAGE = 'ecn-setup';

        const REDIRECT_TRANSIENT = 'ecn_setup_wizard_redirect';

        const DONE_OPTION = 'ecn_setup_wizard_done';

        public function __construct() {
            if ( ! is_admin() ) {
                return;
            }
            add_action( 'admin_menu', [ $this, 'admin_menu' ], 20 );
            add_filter( 'plugin_action_links', [ $this, 'plugin_action_links' ], 10, 2 );
            add_action( 'admin_init', [ $this, 'maybe_redirect' ] );
            add_action( 'admin_init', [ $this, 'maybe_skip' ] );
            add_action( 'admin_enqueue_scripts', [ $this, 'enqueue_scripts' ] );
            add_action( 'ecn_after_settings_title', [ $this, 'main_page_prompt' ] );
            add_action( 'ecn_additional_settings_page_rows_after', [ $this, 'settings_row' ] );
            add_action( 'wp_ajax_ecn_setup_preview', [ $this, 'ajax_preview' ] );
            add_action( 'wp_ajax_ecn_setup_save', [ $this, 'ajax_save' ] );
        }

        /**
         * Called from the plugin's activation hook. The redirect happens on the next admin page load.
         */
        public static function activated() {
            set_transient( self::REDIRECT_TRANSIENT, 1, 30 );
        }

        public static function get_url() {
            return admin_url( 'admin.php?page=' . self::PAGE );
        }

        private function get_capability() {
            return apply_filters( 'ecn_admin_capability', 'add_users' );
        }

        /**
         * Listed in the Event Calendar Newsletter menu after Settings, so the wizard can be run again at any time.
         */
        public function admin_menu() {
            add_submenu_page( 'eventcalendarnewsletter', __( 'Event Calendar Newsletter Setup', 'event-calendar-newsletter' ), __( 'Setup Wizard', 'event-calendar-newsletter' ), $this->get_capability(), self::PAGE, [ $this, 'page' ] );
        }

        /**
         * Adds a Setup Wizard link to the plugin's row on the Plugins page, for the free plugin or Pro (which loads
         * this file from its core folder).
         *
         * @param array  $links       Action links.
         * @param string $plugin_file Plugin path relative to the plugins folder.
         *
         * @return array
         */
        public function plugin_action_links( $links, $plugin_file ) {
            $main_file = defined( 'ECN_PRO_PLUGIN_FILE' ) ? ECN_PRO_PLUGIN_FILE : dirname( __DIR__ ) . '/event-calendar-newsletter.php';
            if ( plugin_basename( $main_file ) !== $plugin_file || ! current_user_can( $this->get_capability() ) ) {
                return $links;
            }
            return array_merge( [ 'ecn-setup' => '<a href="' . esc_url( self::get_url() ) . '">' . esc_html__( 'Setup Wizard', 'event-calendar-newsletter' ) . '</a>' ], $links );
        }

        /**
         * Whether the site already has Event Calendar Newsletter settings, from before this wizard existed.
         */
        private function is_configured() {
            return '' !== (string) get_ecn_option( 'event_calendar', '' );
        }

        private function should_offer() {
            return ! get_option( self::DONE_OPTION ) && ! $this->is_configured();
        }

        /**
         * Open the wizard once after a single plugin activation, for sites that have not set up the plugin yet.
         */
        public function maybe_redirect() {
            if ( ! get_transient( self::REDIRECT_TRANSIENT ) ) {
                return;
            }
            delete_transient( self::REDIRECT_TRANSIENT );

            if ( wp_doing_ajax() || is_network_admin() || isset( $_GET['activate-multi'] ) || ! current_user_can( $this->get_capability() ) || ! $this->should_offer() || ! apply_filters( 'ecn_setup_wizard_redirect', true ) ) {
                return;
            }
            wp_safe_redirect( self::get_url() );
            exit;
        }

        public function maybe_skip() {
            if ( ! isset( $_GET['page'], $_GET['ecn_skip_setup'], $_GET['_wpnonce'] ) || 'eventcalendarnewsletter' !== $_GET['page'] ) {
                return;
            }

            if ( wp_verify_nonce( $_GET['_wpnonce'], 'ecn_skip_setup' ) && current_user_can( $this->get_capability() ) ) {
                update_option( self::DONE_OPTION, 'skipped', false );
            }
            wp_safe_redirect( admin_url( 'admin.php?page=eventcalendarnewsletter' ) );
            exit;
        }

        public function enqueue_scripts( $hook ) {
            if ( ! isset( $_GET['page'] ) || self::PAGE !== $_GET['page'] ) {
                return;
            }
            wp_enqueue_style( 'ecn-setup-wizard', plugins_url( 'css/setup-wizard.css', __FILE__ ), [], ECN_VERSION );
            wp_enqueue_script( 'ecn-setup-wizard', plugins_url( 'js/setup-wizard.js', __FILE__ ), [ 'jquery' ], ECN_VERSION, true );
            wp_localize_script(
                'ecn-setup-wizard',
                'ecn_setup',
                [
                    'nonce' => wp_create_nonce( 'ecn_setup' ),
                    'admin_nonce' => wp_create_nonce( 'ecn_admin' ),
                    'copied' => __( 'Copied', 'event-calendar-newsletter' ),
                    'press_to_copy' => __( 'Selected: press Ctrl+C or Cmd+C to copy', 'event-calendar-newsletter' ),
                    /* translators: %s: HTTP status, such as "500 Internal Server Error" */
                    'request_failed' => __( 'The preview failed (%s). Another plugin or the theme may have caused a PHP error; check the PHP error log for details.', 'event-calendar-newsletter' ),
                ]
            );

            // Other plugins' notices crowd the wizard; they show again on every other screen.
            add_action(
                'in_admin_header',
                function () {
                    remove_all_actions( 'admin_notices' );
                    remove_all_actions( 'all_admin_notices' );
                },
                1000
            );
        }

        /**
         * On the main page, point sites that never ran the wizard to it.
         */
        public function main_page_prompt() {
            if ( ! $this->should_offer() || isset( $_GET['saved_template_id'] ) ) {
                return;
            } ?>
            <div class="notice notice-info inline ecn-setup-prompt">
                <p>
                    <strong><?php echo esc_html__( 'New to Event Calendar Newsletter?', 'event-calendar-newsletter' ); ?></strong>
                    <?php echo esc_html__( 'The setup wizard previews your events and gets them ready to paste in about two minutes.', 'event-calendar-newsletter' ); ?>
                </p>
                <p>
                    <a class="button button-primary" href="<?php echo esc_url( self::get_url() ); ?>"><?php echo esc_html__( 'Run the setup wizard', 'event-calendar-newsletter' ); ?></a>
                    <a class="button-link" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin.php?page=eventcalendarnewsletter&ecn_skip_setup=1' ), 'ecn_skip_setup' ) ); ?>"><?php echo esc_html__( 'No thanks', 'event-calendar-newsletter' ); ?></a>
                </p>
            </div>
            <?php
        }

        public function settings_row() {
            ?>
            <tr valign="top">
                <th scope="row"><?php echo esc_html__( 'Setup Wizard', 'event-calendar-newsletter' ); ?></th>
                <td><a class="button" href="<?php echo esc_url( self::get_url() ); ?>"><?php echo esc_html__( 'Run the setup wizard again', 'event-calendar-newsletter' ); ?></a></td>
            </tr>
            <?php
        }

        /**
         * The email tools offered in the wizard, with paste instructions for copying from the free plugin.
         *
         * @return array identifier => [ name, paste tip ]
         */
        public static function get_email_tools() {
            return apply_filters(
                'ecn_setup_email_tools',
                [
                    'mailchimp' => [ 'Mailchimp', __( 'In the email builder, add a Code block (or open a Text block\'s code view) and paste the HTML.', 'event-calendar-newsletter' ) ],
                    'mailpoet' => [ 'MailPoet', __( 'In the classic editor, paste the formatted text into a Text block, then add event images with Image blocks, because Text blocks drop images. In the new block editor (beta), paste the formatted text and the images come along.', 'event-calendar-newsletter' ) ],
                    'fluentcrm' => [ 'FluentCRM', __( 'In the email editor, add a Custom HTML block and paste the HTML.', 'event-calendar-newsletter' ) ],
                    'brevo' => [ 'Brevo', __( 'In the drag and drop editor, add an HTML block and paste the HTML.', 'event-calendar-newsletter' ) ],
                    'activecampaign' => [ 'ActiveCampaign', __( 'Add an HTML block, or a Text block in code view, and paste the HTML.', 'event-calendar-newsletter' ) ],
                    'newsletter' => [ 'Newsletter', __( 'In the composer, add an HTML block and paste the HTML.', 'event-calendar-newsletter' ) ],
                    'other' => [ __( 'Something else', 'event-calendar-newsletter' ), __( 'Paste the HTML into your email tool\'s HTML or code block, or the formatted text into its visual editor.', 'event-calendar-newsletter' ) ],
                ]
            );
        }

        /**
         * Where "See how Pro automates ..." goes for each email tool: the tool's guide on eventcalendarnewsletter.com,
         * with free=1 so the page shows that automation needs Pro, or the features page for tools without a guide.
         *
         * @param string $tool Email tool identifier from get_email_tools().
         *
         * @return string
         */
        public static function get_pro_automation_url( $tool ) {
            $guides = apply_filters(
                'ecn_setup_pro_automation_guides',
                [
                    'mailchimp' => 'docs/creating-an-automatic-mailing-of-your-events-with-mailchimp/',
                    'mailpoet' => 'docs/mailpoet-support/',
                    'fluentcrm' => 'docs/fluentcrm/',
                    'brevo' => 'docs/brevo/',
                    'activecampaign' => 'docs/tutorial-active-campaign/',
                    'newsletter' => 'docs/newsletter-support/',
                ]
            );
            $args = [
                'utm_source' => 'plugin',
                'utm_medium' => 'link',
                'utm_campaign' => 'setup-wizard',
                'utm_content' => $tool,
            ];

            if ( isset( $guides[$tool] ) ) {
                return add_query_arg( array_merge( [ 'free' => 1 ], $args ), 'https://eventcalendarnewsletter.com/' . $guides[$tool] );
            }

            return add_query_arg( $args, 'https://eventcalendarnewsletter.com/features/' );
        }

        /**
         * Each available calendar with its upcoming events: the number in the next 90 days and the next one within a
         * year.
         *
         * @return array[]
         */
        public function get_calendars() {
            $calendars = [];

            foreach ( ECNCalendarFeedFactory::get_available_calendar_feeds() as $feed ) {
                $calendar = [
                    'id' => $feed->get_identifier(),
                    'name' => $feed->get_description(),
                    'count' => 0,
                    'next' => null,
                    'error' => '',
                ];

                try {
                    $start = new DateTimeImmutable( wp_date( 'Y-m-d' ) . ' 00:00:00', wp_timezone() );
                    $events = $feed->get_events(
                        $start->getTimestamp(),
                        $start->modify( '+1 year' )->getTimestamp(),
                        [
                            'event_calendar' => $feed->get_identifier(),
                            'events_future_in_days' => 365,
                        ]
                    );
                    $limit = $start->modify( '+90 days' )->getTimestamp();

                    foreach ( (array) $events as $event ) {
                        if ( $event->get_start_date() < $limit ) {
                            $calendar['count']++;
                        }

                        if ( $event->get_start_date() >= time() && ( ! $calendar['next'] || $event->get_start_date() < $calendar['next']['time'] ) ) {
                            $calendar['next'] = [
                                'title' => $event->get_title(),
                                'date' => date_i18n( get_option( 'date_format' ), $event->get_start_date() ),
                                'time' => $event->get_start_date(),
                            ];
                        }
                    }
                } catch ( Throwable $e ) {
                    $calendar['error'] = $e->getMessage();
                }
                $calendars[] = $calendar;
            }

            // Default to the calendar with the most upcoming events.
            usort(
                $calendars,
                function ( $a, $b ) {
                    return $b['count'] - $a['count'];
                }
            );

            return $calendars;
        }

        /**
         * The Events Calendar's install state, for the one-click install offered when no calendar is active.
         *
         * @return array With 'action' (install, activate or none) and 'url'.
         */
        private function get_tec_install() {
            $plugin = 'the-events-calendar/the-events-calendar.php';

            if ( file_exists( WP_PLUGIN_DIR . '/' . $plugin ) ) {
                if ( current_user_can( 'activate_plugins' ) ) {
                    return [
                        'action' => 'activate',
                        'url' => wp_nonce_url( admin_url( 'plugins.php?action=activate&plugin=' . rawurlencode( $plugin ) ), 'activate-plugin_' . $plugin ),
                    ];
                }
            } elseif ( current_user_can( 'install_plugins' ) ) {
                return [
                    'action' => 'install',
                    'url' => wp_nonce_url( self_admin_url( 'update.php?action=install-plugin&plugin=the-events-calendar' ), 'install-plugin_the-events-calendar' ),
                ];
            }

            return [ 'action' => 'none', 'url' => admin_url( 'plugin-install.php?s=the+events+calendar&tab=search&type=term' ) ];
        }

        public function page() {
            $calendars = $this->get_calendars();
            $pro_only_calendars = class_exists( 'ECNPro' ) ? [] : ecn_available_pro_calendars();
            $tec_install = $this->get_tec_install();
            $email_tools = self::get_email_tools();
            $saved_tool = get_ecn_option( 'email_tool', '' );
            $saved_range = intval( get_ecn_option( 'events_future_in_days', 30 ) );
            $saved_design = get_ecn_option( 'design', 'default' );
            $is_pro = class_exists( 'ECNPro' );
            $ranges = [
                7 => __( '1 week', 'event-calendar-newsletter' ),
                14 => __( '2 weeks', 'event-calendar-newsletter' ),
                30 => __( '1 month', 'event-calendar-newsletter' ),
                60 => __( '2 months', 'event-calendar-newsletter' ),
                90 => __( '3 months', 'event-calendar-newsletter' ),
            ];

            if ( ! isset( $ranges[$saved_range] ) ) {
                $saved_range = 30;
            }
            $data = [ 'design' => in_array( $saved_design, [ false, 'custom', '' ], true ) ? 'default' : $saved_design ];
            $skip_url = wp_nonce_url( admin_url( 'admin.php?page=eventcalendarnewsletter&ecn_skip_setup=1' ), 'ecn_skip_setup' );

            include __DIR__ . '/admin/setup-wizard.php';
        }

        /**
         * Build the request data for a preview or save from the wizard's form.
         *
         * @return array
         */
        private function get_request_data() {
            $data = [];
            parse_str( isset( $_POST['data'] ) ? wp_unslash( $_POST['data'] ) : '', $data );

            return [
                'event_calendar' => isset( $data['event_calendar'] ) ? sanitize_text_field( $data['event_calendar'] ) : '',
                'events_future_in_days' => isset( $data['events_future_in_days'] ) ? intval( $data['events_future_in_days'] ) : 30,
                'design' => isset( $data['design'] ) ? sanitize_key( $data['design'] ) : 'default',
                'email_tool' => isset( $data['email_tool'] ) ? sanitize_key( $data['email_tool'] ) : '',
                'group_events' => 'normal',
                'format' => '',
            ];
        }

        /**
         * Generate the newsletter for the wizard's settings without saving anything, so a rerun never clears filters
         * saved on the main page.
         */
        public function ajax_preview() {
            check_ajax_referer( 'ecn_setup', 'nonce' );

            if ( ! current_user_can( $this->get_capability() ) ) {
                wp_send_json( [ 'error' => true, 'message' => __( 'You are not allowed to do this.', 'event-calendar-newsletter' ) ], 403 );
            }
            global $ecn_admin_class;
            $data = $this->get_request_data();

            try {
                $data['events'] = $ecn_admin_class->get_events( $data );
            } catch ( Exception $e ) {
                wp_send_json( [ 'error' => true, 'message' => $e->getMessage() ] );
            }
            $output = $ecn_admin_class->process_output( $data );

            if ( ! is_string( $output ) ) {
                wp_send_json( [ 'error' => true, 'message' => $output->getMessage() ] );
            }
            $response = [
                'success' => true,
                'result' => $ecn_admin_class->strip_page_builder_shortcodes( $output ),
                'count' => count( $data['events'] ),
            ];

            if ( ! count( $data['events'] ) ) {
                $response = array_merge( $response, $ecn_admin_class->get_no_events_response( $data ) );

                // The main page's message points to its filters, which the wizard does not have.
                if ( empty( $response['next_event'] ) ) {
                    $response['message'] = __( 'There are no upcoming events in the next 12 months. Add an event to your calendar to see it in the preview.', 'event-calendar-newsletter' );
                }
            }
            wp_send_json( $response );
        }

        /**
         * Save the wizard's choices as the main page's settings and mark the wizard done.
         */
        public function ajax_save() {
            check_ajax_referer( 'ecn_setup', 'nonce' );

            if ( ! current_user_can( $this->get_capability() ) ) {
                wp_send_json_error( null, 403 );
            }
            $data = $this->get_request_data();

            if ( $data['event_calendar'] ) {
                save_ecn_option( 'event_calendar', $data['event_calendar'] );
                save_ecn_option( 'events_future_in_days', $data['events_future_in_days'] );
                save_ecn_option( 'design', $data['design'] );
            }

            if ( isset( self::get_email_tools()[$data['email_tool']] ) ) {
                save_ecn_option( 'email_tool', $data['email_tool'] );
            }
            update_option( self::DONE_OPTION, time(), false );

            do_action( 'ecn_setup_wizard_saved', $data );

            wp_send_json_success();
        }
    }

    $GLOBALS['ecn_setup_wizard'] = new ECNSetupWizard();
}
