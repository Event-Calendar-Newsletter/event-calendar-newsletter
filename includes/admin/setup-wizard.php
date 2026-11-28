<?php
/**
 * Setup wizard page. Variables come from ECNSetupWizard::page().
 *
 * @since [version]
 */
defined( 'ABSPATH' ) or exit;
$steps = [
    1 => __( 'Calendar', 'event-calendar-newsletter' ),
    2 => __( 'Events and design', 'event-calendar-newsletter' ),
    3 => __( 'Email tool', 'event-calendar-newsletter' ),
    4 => __( 'Done', 'event-calendar-newsletter' ),
];
?>
<div class="wrap ecn-setup">
    <h1 class="screen-reader-text"><?php echo esc_html__( 'Event Calendar Newsletter Setup', 'event-calendar-newsletter' ); ?></h1>

    <ol class="ecn-setup-steps">
        <?php foreach ( $steps as $number => $label ): ?>
            <li data-step="<?php echo esc_attr( $number ); ?>"<?php echo 1 === $number ? ' class="current" aria-current="step"' : ''; ?>><?php echo esc_html( $label ); ?></li>
        <?php endforeach; ?>
    </ol>

    <form class="ecn-setup-card" id="ecn-setup-form">

        <section class="ecn-setup-step" data-step="1">
            <?php if ( $calendars ): ?>
                <h2><?php echo esc_html__( 'Welcome to Event Calendar Newsletter', 'event-calendar-newsletter' ); ?></h2>
                <p class="ecn-setup-lead"><?php echo esc_html__( 'In a couple of minutes your upcoming events will be formatted and ready to paste into your next email.', 'event-calendar-newsletter' ); ?></p>
                <?php do_action( 'ecn_setup_wizard_calendar_step_before' ); ?>
                <fieldset>
                    <legend class="ecn-setup-label"><?php echo esc_html( _n( 'Your calendar', 'Which calendar has the events for your newsletter?', count( $calendars ), 'event-calendar-newsletter' ) ); ?></legend>
                    <?php foreach ( $calendars as $index => $calendar ): ?>
                        <label class="ecn-setup-option">
                            <input type="radio" name="event_calendar" value="<?php echo esc_attr( $calendar['id'] ); ?>"<?php checked( 0, $index ); ?> />
                            <span>
                                <strong><?php echo esc_html( $calendar['name'] ); ?></strong>
                                <span class="ecn-setup-meta">
                                    <?php if ( $calendar['error'] ): ?>
                                        <?php echo esc_html( sprintf( __( 'Finish setting up this calendar on the main page: %s', 'event-calendar-newsletter' ), $calendar['error'] ) ); ?>
                                    <?php elseif ( $calendar['count'] ): ?>
                                        <?php echo esc_html( sprintf( _n( '%d event in the next 3 months.', '%d events in the next 3 months.', $calendar['count'], 'event-calendar-newsletter' ), $calendar['count'] ) ); ?>
                                        <?php echo esc_html( sprintf( __( 'Next: %1$s on %2$s', 'event-calendar-newsletter' ), $calendar['next']['title'], $calendar['next']['date'] ) ); ?>
                                    <?php elseif ( $calendar['next'] ): ?>
                                        <?php echo esc_html( sprintf( __( 'No events in the next 3 months. Next: %1$s on %2$s', 'event-calendar-newsletter' ), $calendar['next']['title'], $calendar['next']['date'] ) ); ?>
                                    <?php else: ?>
                                        <?php echo esc_html__( 'No upcoming events yet. Add a few to your calendar to see them in the preview.', 'event-calendar-newsletter' ); ?>
                                    <?php endif; ?>
                                </span>
                            </span>
                        </label>
                    <?php endforeach; ?>
                </fieldset>
            <?php else: ?>
                <h2><?php echo esc_html__( 'Let\'s find your events', 'event-calendar-newsletter' ); ?></h2>
                <?php if ( $pro_only_calendars ): ?>
                    <div class="notice notice-info inline"><p>
                        <?php echo esc_html( sprintf( _n( 'Found %s. This calendar is supported in Event Calendar Newsletter Pro.', 'Found %s. These calendars are supported in Event Calendar Newsletter Pro.', count( $pro_only_calendars ), 'event-calendar-newsletter' ), implode( ', ', $pro_only_calendars ) ) ); ?>
                    </p></div>
                    <p>
                        <a class="button button-primary" target="_blank" href="https://eventcalendarnewsletter.com/pro/?utm_source=plugin&utm_medium=link&utm_campaign=setup-wizard&utm_content=pro-only-calendar"><?php echo esc_html__( 'See Event Calendar Newsletter Pro', 'event-calendar-newsletter' ); ?></a>
                    </p>
                    <p class="ecn-setup-meta"><?php echo esc_html__( 'Or use a calendar the free version supports, such as The Events Calendar:', 'event-calendar-newsletter' ); ?></p>
                <?php else: ?>
                    <div class="notice notice-warning inline"><p><?php echo esc_html__( 'No supported events calendar plugin is active on this site. Event Calendar Newsletter reads the events from your calendar plugin.', 'event-calendar-newsletter' ); ?></p></div>
                <?php endif; ?>
                <p>
                    <?php if ( 'install' === $tec_install['action'] ): ?>
                        <a class="button<?php echo $pro_only_calendars ? '' : ' button-primary'; ?>" href="<?php echo esc_url( $tec_install['url'] ); ?>"><?php echo esc_html__( 'Install The Events Calendar (free)', 'event-calendar-newsletter' ); ?></a>
                    <?php elseif ( 'activate' === $tec_install['action'] ): ?>
                        <a class="button<?php echo $pro_only_calendars ? '' : ' button-primary'; ?>" href="<?php echo esc_url( $tec_install['url'] ); ?>"><?php echo esc_html__( 'Activate The Events Calendar', 'event-calendar-newsletter' ); ?></a>
                    <?php else: ?>
                        <a class="button" href="<?php echo esc_url( $tec_install['url'] ); ?>"><?php echo esc_html__( 'Find The Events Calendar', 'event-calendar-newsletter' ); ?></a>
                    <?php endif; ?>
                    <a class="ecn-setup-link" target="_blank" href="https://eventcalendarnewsletter.com/docs/set-event-calendar-wordpress-site/?utm_source=plugin&utm_medium=link&utm_campaign=setup-wizard"><?php echo esc_html__( 'See all supported calendars', 'event-calendar-newsletter' ); ?></a>
                </p>
                <p class="ecn-setup-meta"><?php echo esc_html__( 'Come back to Event Calendar Newsletter once your calendar is active; this setup picks up where you left off.', 'event-calendar-newsletter' ); ?></p>
            <?php endif; ?>
        </section>

        <section class="ecn-setup-step" data-step="2" hidden>
            <h2><?php echo esc_html__( 'Pick your events and a design', 'event-calendar-newsletter' ); ?></h2>
            <div class="ecn-setup-split">
                <div>
                    <label class="ecn-setup-label" for="ecn-setup-range"><?php echo esc_html__( 'Upcoming events', 'event-calendar-newsletter' ); ?></label>
                    <select id="ecn-setup-range" name="events_future_in_days">
                        <?php foreach ( $ranges as $days => $label ): ?>
                            <option value="<?php echo esc_attr( $days ); ?>"<?php selected( $saved_range, $days ); ?>><?php echo esc_html( $label ); ?></option>
                        <?php endforeach; ?>
                    </select>

                    <fieldset class="ecn-setup-designs">
                        <legend class="ecn-setup-label"><?php echo esc_html__( 'Design', 'event-calendar-newsletter' ); ?></legend>
                        <label><input type="radio" name="design" value="default"<?php checked( 'default', $data['design'] ); ?>> <?php echo esc_html__( 'Default', 'event-calendar-newsletter' ); ?></label><br />
                        <label><input type="radio" name="design" value="compact"<?php checked( 'compact', $data['design'] ); ?>> <?php echo esc_html__( 'Minimal/Compact', 'event-calendar-newsletter' ); ?></label><br />
                        <?php do_action( 'ecn_designs', $data ); ?>
                    </fieldset>
                    <p class="ecn-setup-meta"><?php echo esc_html__( 'You can filter events and write your own format with tags like {title} on the main page later.', 'event-calendar-newsletter' ); ?></p>
                </div>
                <div>
                    <span class="ecn-setup-label"><?php echo esc_html__( 'Preview with your events', 'event-calendar-newsletter' ); ?></span>
                    <div class="ecn-setup-message notice inline" role="status" hidden>
                        <p class="ecn-setup-message-text"></p>
                        <p class="ecn-setup-message-action" hidden><button type="button" class="button ecn-setup-suggested"></button></p>
                    </div>
                    <div class="ecn-setup-preview" aria-live="polite"><span class="spinner is-active"></span></div>
                </div>
            </div>
        </section>

        <section class="ecn-setup-step" data-step="3" hidden>
            <h2><?php echo esc_html__( 'Where do you send your newsletter?', 'event-calendar-newsletter' ); ?></h2>
            <p class="ecn-setup-lead"><?php echo esc_html__( 'You\'ll get the steps for adding your events in that tool.', 'event-calendar-newsletter' ); ?></p>
            <fieldset class="ecn-setup-tools">
                <legend class="screen-reader-text"><?php echo esc_html__( 'Email tool', 'event-calendar-newsletter' ); ?></legend>
                <?php foreach ( $email_tools as $tool => $details ): ?>
                    <label class="ecn-setup-tool">
                        <input type="radio" name="email_tool" value="<?php echo esc_attr( $tool ); ?>"<?php checked( $saved_tool ? $saved_tool : 'mailchimp', $tool ); ?> />
                        <span><?php echo esc_html( $details[0] ); ?></span>
                    </label>
                <?php endforeach; ?>
            </fieldset>
        </section>

        <section class="ecn-setup-step" data-step="4" hidden>
            <?php do_action( 'ecn_setup_wizard_done_step_before', $email_tools ); ?>
            <h2><?php echo esc_html__( 'Your events are ready', 'event-calendar-newsletter' ); ?></h2>
            <p>
                <button type="button" class="button button-primary ecn-setup-copy" data-copy="html"><?php echo esc_html__( 'Copy HTML', 'event-calendar-newsletter' ); ?></button>
                <button type="button" class="button ecn-setup-copy" data-copy="formatted"><?php echo esc_html__( 'Copy formatted text', 'event-calendar-newsletter' ); ?></button>
            </p>
            <?php foreach ( $email_tools as $tool => $details ): ?>
                <div class="notice notice-info inline ecn-setup-tip" data-tool="<?php echo esc_attr( $tool ); ?>" hidden>
                    <p><strong><?php echo esc_html( 'other' === $tool ? __( 'Pasting into your email tool:', 'event-calendar-newsletter' ) : sprintf( __( 'Pasting into %s:', 'event-calendar-newsletter' ), $details[0] ) ); ?></strong> <?php echo esc_html( $details[1] ); ?></p>
                </div>
            <?php endforeach; ?>
            <div class="ecn-setup-done-output" hidden></div>
            <textarea class="ecn-setup-done-html screen-reader-text" readonly tabindex="-1" aria-hidden="true"></textarea>

            <?php if ( ! $is_pro ): ?>
                <?php foreach ( $email_tools as $tool => $details ): ?>
                    <?php if ( 'other' === $tool ) {
                        continue;
                    } ?>
                    <div class="ecn-setup-pro" data-tool="<?php echo esc_attr( $tool ); ?>" hidden>
                        <p class="ecn-setup-label"><?php echo esc_html__( 'Skip the copy and paste for every newsletter', 'event-calendar-newsletter' ); ?></p>
                        <p><?php echo esc_html( sprintf( __( 'Event Calendar Newsletter Pro keeps these settings as a saved template and adds your upcoming events to your %s emails automatically.', 'event-calendar-newsletter' ), $details[0] ) ); ?></p>
                        <p><a class="button" target="_blank" href="<?php echo esc_url( 'https://eventcalendarnewsletter.com/pro/?utm_source=plugin&utm_medium=link&utm_campaign=setup-wizard&utm_content=' . $tool ); ?>"><?php echo esc_html( sprintf( __( 'See how Pro automates %s', 'event-calendar-newsletter' ), $details[0] ) ); ?></a></p>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
            <?php do_action( 'ecn_setup_wizard_done_step_after', $email_tools ); ?>
        </section>

        <div class="ecn-setup-footer">
            <span>
                <a class="ecn-setup-skip" href="<?php echo esc_url( $skip_url ); ?>"><?php echo esc_html__( 'Skip setup', 'event-calendar-newsletter' ); ?></a>
                <button type="button" class="button-link ecn-setup-back" hidden><?php echo esc_html__( 'Back', 'event-calendar-newsletter' ); ?></button>
            </span>
            <span>
                <button type="button" class="button button-primary ecn-setup-next" data-finish-label="<?php echo esc_attr( apply_filters( 'ecn_setup_wizard_finish_label', __( 'Get my newsletter', 'event-calendar-newsletter' ) ) ); ?>"<?php disabled( empty( $calendars ) ); ?>><?php echo esc_html__( 'Continue', 'event-calendar-newsletter' ); ?></button>
                <a class="button ecn-setup-finish" href="<?php echo esc_url( admin_url( 'admin.php?page=eventcalendarnewsletter' ) ); ?>" hidden><?php echo esc_html__( 'Go to Event Calendar Newsletter', 'event-calendar-newsletter' ); ?></a>
            </span>
        </div>
    </form>
</div>
