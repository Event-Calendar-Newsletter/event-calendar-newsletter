<?php

if ( ! class_exists( 'ECNCalendarFeedEventin' ) ) {
    /**
     * Eventin (wordpress.org/plugins/wp-event-solution).
     *
     * Events are `etn` posts with the date (`Y-m-d`) and time in separate meta, in the
     * event's own time zone (`event_timezone`, defaulting to the site's). Each occurrence
     * of a recurring event is a child post, so the parent is skipped.
     *
     * @since [version]
     */
    class ECNCalendarFeedEventin extends ECNCalendarFeed {

        public function get_available_format_tags() {
            return [
                'start_date',
                'start_time',
                'end_date',
                'end_time',
                'title',
                'all_day',
                'description',
                'excerpt',
                'location_name',
                'location_address',
                'link',
                'link_url',
                'event_image',
                'event_image_url',
                'event_cost',
                'organizer_name',
                'organizer_email',
                'categories',
                'category_links',
                'tags',
                'tag_links',
                'recurring',
            ];
        }

        /**
         * @param $start_date int
         * @param $end_date   int
         * @param $data       array
         *
         * @return ECNCalendarEvent[]
         */
        public function get_events( $start_date, $end_date, $data = [] ) {
            $retval = [];

            // Dates are stored without a time zone, so widen by a day and check the exact time below.
            $args = apply_filters( 'ecn_fetch_events_args-' . $this->get_identifier(), [
                'post_type' => 'etn',
                'post_status' => 'publish',
                'posts_per_page' => 10000,
                'meta_query' => [
                    [
                        'key' => 'etn_start_date',
                        'value' => [ wp_date( 'Y-m-d', $start_date - DAY_IN_SECONDS ), wp_date( 'Y-m-d', $end_date + DAY_IN_SECONDS ) ],
                        'compare' => 'BETWEEN',
                        'type' => 'DATE',
                    ],
                ],
            ], $start_date, $end_date, $data );

            $query = new WP_Query( $args );

            foreach ( $query->posts as $event ) {
                if ( $this->is_recurring_parent( $event ) ) {
                    continue;
                }

                $start = $this->get_datetime( $event->ID, 'etn_start_date', 'etn_start_time' );

                if ( ! $start || $start->getTimestamp() < $start_date || $start->getTimestamp() > $end_date ) {
                    continue;
                }

                $end = $this->get_datetime( $event->ID, 'etn_end_date', 'etn_end_time' );

                if ( ! $end || $end < $start ) {
                    $end = $start;
                }

                $image_url = false;
                $image_src = wp_get_attachment_image_src( get_post_thumbnail_id( $event->ID ), apply_filters( 'ecn_image_size', 'medium', $event->ID ) );

                if ( ! empty( $image_src ) ) {
                    $image_url = $image_src[0];
                } elseif ( get_post_meta( $event->ID, 'event_banner', true ) ) {
                    $image_url = get_post_meta( $event->ID, 'event_banner', true );
                }

                $organizer = $this->get_organizer( $event->ID );
                $location = $this->get_location( $event->ID );
                $parent_id = (int) $event->post_parent;

                $retval[] = new ECNCalendarEvent( apply_filters( 'ecn_create_calendar_event_args-' . $this->get_identifier(), [
                    'plugin' => $this->get_identifier(),
                    // ECNCalendarEvent formats dates without a time zone conversion, so pass site-local times.
                    'start_date' => wp_date( 'Y-m-d H:i:s', $start->getTimestamp() ),
                    'end_date' => wp_date( 'Y-m-d H:i:s', $end->getTimestamp() ),
                    'published_date' => get_the_date( 'Y-m-d H:i:s', $event ),
                    'title' => stripslashes_deep( $event->post_title ),
                    'description' => stripslashes_deep( $event->post_content ),
                    'excerpt' => stripslashes_deep( $event->post_excerpt ),
                    // Occurrences inherit their categories and tags from the series.
                    'categories' => $this->get_terms( $event->ID, $parent_id, 'etn_category' ),
                    'tags' => $this->get_terms( $event->ID, $parent_id, 'etn_tags' ),
                    'location_name' => $location,
                    'location_address' => $location,
                    'link' => get_permalink( $event ),
                    'event_image_url' => $image_url,
                    'event_image_alt' => $event->post_title,
                    'event_cost' => $this->get_cost( $event->ID ),
                    'organizer_name' => $organizer['name'],
                    'organizer_email' => $organizer['email'],
                    'recurrence_text' => $parent_id ? __( 'Recurring', 'event-calendar-newsletter' ) : '',
                ], $event ) );
            }

            return $this->sort_events_by_start_date( $retval );
        }

        /**
         * A recurring parent holds the series settings; its occurrences are child posts.
         *
         * @param WP_Post $event
         *
         * @return bool
         */
        private function is_recurring_parent( $event ) {
            return 'yes' === get_post_meta( $event->ID, 'recurring_enabled', true ) && 0 === (int) $event->post_parent;
        }

        /**
         * @param int    $post_id
         * @param string $date_key
         * @param string $time_key
         *
         * @return DateTimeImmutable|false
         */
        private function get_datetime( $post_id, $date_key, $time_key ) {
            $date = (string) get_post_meta( $post_id, $date_key, true );

            if ( '' === $date ) {
                return false;
            }

            $time = (string) get_post_meta( $post_id, $time_key, true );
            $timezone = $this->get_timezone( $post_id );

            if ( function_exists( 'etn_parse_event_datetime' ) ) {
                $datetime = etn_parse_event_datetime( $date, $time, $timezone );

                return $datetime instanceof DateTimeInterface ? DateTimeImmutable::createFromFormat( 'U', (string) $datetime->getTimestamp() ) : false;
            }

            try {
                return new DateTimeImmutable( trim( $date . ' ' . $time ), $timezone );
            } catch ( Exception $e ) {
                return false;
            }
        }

        /**
         * @param int $post_id
         *
         * @return DateTimeZone
         */
        private function get_timezone( $post_id ) {
            $timezone = (string) get_post_meta( $post_id, 'event_timezone', true );

            if ( $timezone && function_exists( 'etn_create_date_timezone' ) ) {
                $timezone = etn_create_date_timezone( $timezone );
            }

            if ( $timezone ) {
                try {
                    return new DateTimeZone( $timezone );
                } catch ( Exception $e ) {
                    // Fall back to the site time zone.
                }
            }

            return wp_timezone();
        }

        /**
         * @param int $post_id
         *
         * @return string
         */
        private function get_location( $post_id ) {
            if ( 'online' === get_post_meta( $post_id, 'event_type', true ) ) {
                return __( 'Online', 'event-calendar-newsletter' );
            }

            $location = get_post_meta( $post_id, 'etn_event_location', true );

            if ( is_array( $location ) ) {
                return ! empty( $location['address'] ) ? trim( (string) $location['address'] ) : '';
            }

            return is_string( $location ) ? trim( $location ) : '';
        }

        /**
         * The lowest ticket price, or "Free" when every ticket costs nothing.
         *
         * @param int $post_id
         *
         * @return string
         */
        private function get_cost( $post_id ) {
            $tickets = get_post_meta( $post_id, 'etn_ticket_variations', true );

            if ( ! is_array( $tickets ) || empty( $tickets ) ) {
                return '';
            }

            $prices = [];

            foreach ( $tickets as $ticket ) {
                if ( is_array( $ticket ) && isset( $ticket['etn_ticket_price'] ) && is_numeric( $ticket['etn_ticket_price'] ) ) {
                    $prices[] = (float) $ticket['etn_ticket_price'];
                }
            }

            if ( empty( $prices ) ) {
                return '';
            }

            $lowest = min( $prices );

            if ( $lowest <= 0 && max( $prices ) <= 0 ) {
                return __( 'Free', 'event-calendar-newsletter' );
            }

            return (string) $lowest;
        }

        /**
         * Organizers are WordPress users whose IDs are in `etn_event_organizer`.
         *
         * @param int $post_id
         *
         * @return array
         */
        private function get_organizer( $post_id ) {
            $retval = [ 'name' => '', 'email' => '' ];
            $ids = array_filter( array_map( 'intval', (array) get_post_meta( $post_id, 'etn_event_organizer', true ) ) );
            $names = [];
            $emails = [];

            foreach ( $ids as $id ) {
                $user = get_userdata( $id );

                if ( ! $user ) {
                    continue;
                }
                $names[] = $user->display_name;
                $emails[] = $user->user_email;
            }

            $retval['name'] = implode( ', ', $names );
            $retval['email'] = implode( ', ', $emails );

            return $retval;
        }

        /**
         * @param int    $post_id
         * @param int    $parent_id
         * @param string $taxonomy
         *
         * @return array
         */
        private function get_terms( $post_id, $parent_id, $taxonomy ) {
            if ( ! taxonomy_exists( $taxonomy ) ) {
                return [];
            }

            $terms = get_the_terms( $post_id, $taxonomy );

            if ( ( ! is_array( $terms ) || empty( $terms ) ) && $parent_id ) {
                $terms = get_the_terms( $parent_id, $taxonomy );
            }

            return is_array( $terms ) ? $terms : [];
        }

        public function get_description() {
            return 'Eventin';
        }

        public function get_identifier() {
            return 'eventin';
        }

        public function is_feed_available() {
            return class_exists( 'Wpeventin' );
        }
    }
}
