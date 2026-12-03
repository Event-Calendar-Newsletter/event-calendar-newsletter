<?php

if ( ! class_exists( 'ECNCalendarFeedWPEventManager' ) ) {
    /**
     * WP Event Manager (wordpress.org/plugins/wp-event-manager).
     *
     * Events are `event_listing` posts. Start and end are stored in site-local time as
     * `Y-m-d H:i:s` in `_event_start_date` and `_event_end_date`.
     *
     * @since [version]
     */
    class ECNCalendarFeedWPEventManager extends ECNCalendarFeed {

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
                'location_city',
                'location_zip',
                'location_country',
                'link',
                'link_url',
                'event_image',
                'event_image_url',
                'event_website',
                'event_cost',
                'organizer_name',
                'organizer_email',
                'organizer_website',
                'categories',
                'category_links',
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

            $args = apply_filters( 'ecn_fetch_events_args-' . $this->get_identifier(), [
                'post_type' => 'event_listing',
                'post_status' => 'publish',
                'posts_per_page' => 10000,
                'meta_key' => '_event_start_date',
                'orderby' => 'meta_value',
                'order' => 'ASC',
                'meta_query' => [
                    [
                        'key' => '_event_start_date',
                        'value' => [ wp_date( 'Y-m-d H:i:s', $start_date ), wp_date( 'Y-m-d H:i:s', $end_date ) ],
                        'compare' => 'BETWEEN',
                        'type' => 'DATETIME',
                    ],
                ],
            ], $start_date, $end_date, $data );

            $query = new WP_Query( $args );

            foreach ( $query->posts as $event ) {
                $event_start = get_post_meta( $event->ID, '_event_start_date', true );
                $event_end = get_post_meta( $event->ID, '_event_end_date', true );

                if ( ! $event_start ) {
                    continue;
                }

                $image_url = false;
                $image_src = wp_get_attachment_image_src( get_post_thumbnail_id( $event->ID ), apply_filters( 'ecn_image_size', 'medium', $event->ID ) );

                if ( ! empty( $image_src ) ) {
                    $image_url = $image_src[0];
                } elseif ( function_exists( 'wpem_get_event_banner' ) ) {
                    $banner = wpem_get_event_banner( $event );
                    $image_url = is_array( $banner ) ? reset( $banner ) : $banner;
                }

                $location = $this->get_location( $event );

                $retval[] = new ECNCalendarEvent( apply_filters( 'ecn_create_calendar_event_args-' . $this->get_identifier(), [
                    'plugin' => $this->get_identifier(),
                    'start_date' => $event_start,
                    'end_date' => $event_end ? $event_end : $event_start,
                    'published_date' => get_the_date( 'Y-m-d H:i:s', $event ),
                    'title' => stripslashes_deep( $event->post_title ),
                    'description' => stripslashes_deep( $event->post_content ),
                    'excerpt' => stripslashes_deep( $event->post_excerpt ),
                    'categories' => $this->get_terms( $event->ID, 'event_listing_category' ),
                    'location_name' => $location['location_name'],
                    'location_address' => $location['location_address'],
                    'location_city' => $location['location_city'],
                    'location_zip' => $location['location_zip'],
                    'location_country' => $location['location_country'],
                    'link' => get_permalink( $event ),
                    'event_image_url' => $image_url ? $image_url : false,
                    'event_image_alt' => $event->post_title,
                    // `_registration` holds a URL or an email address; only a URL is a website.
                    'event_website' => wp_http_validate_url( (string) get_post_meta( $event->ID, '_registration', true ) ) ? get_post_meta( $event->ID, '_registration', true ) : '',
                    'event_cost' => $this->get_cost( $event ),
                    'organizer_name' => function_exists( 'wpem_get_organizer_name' ) ? wp_strip_all_tags( (string) wpem_get_organizer_name( $event ) ) : '',
                    'organizer_email' => function_exists( 'wpem_get_event_organizer_email' ) ? (string) wpem_get_event_organizer_email( $event ) : '',
                    'organizer_website' => function_exists( 'wpem_get_organizer_website' ) ? (string) wpem_get_organizer_website( $event ) : '',
                ], $event ) );
            }

            return $this->sort_events_by_start_date( $retval );
        }

        /**
         * Online events have no address. Venues (`_event_venue_ids`) give the name; the
         * free-text `_event_location` is the address otherwise.
         *
         * @param WP_Post $event
         *
         * @return array
         */
        private function get_location( $event ) {
            $location = [
                'location_name' => '',
                'location_address' => '',
                'location_city' => '',
                'location_zip' => '',
                'location_country' => '',
            ];

            if ( 'yes' === get_post_meta( $event->ID, '_event_online', true ) ) {
                $location['location_name'] = __( 'Online', 'event-calendar-newsletter' );

                return $location;
            }

            $venue_id = get_post_meta( $event->ID, '_event_venue_ids', true );

            if ( is_array( $venue_id ) ) {
                $venue_id = reset( $venue_id );
            }

            $venue_name = $venue_id ? get_post_meta( (int) $venue_id, '_venue_name', true ) : '';

            if ( ! $venue_name && $venue_id ) {
                $venue_name = get_the_title( (int) $venue_id );
            }

            $text = (string) get_post_meta( $event->ID, '_event_location', true );
            $address = (string) get_post_meta( $event->ID, '_event_address', true );

            $location['location_name'] = $venue_name ? $venue_name : $text;
            $location['location_address'] = $address ? $address : $text;
            $location['location_zip'] = (string) get_post_meta( $event->ID, '_event_pincode', true );
            $location['location_country'] = (string) get_post_meta( $event->ID, '_event_country', true );

            return $location;
        }

        /**
         * @param WP_Post $event
         *
         * @return string
         */
        private function get_cost( $event ) {
            if ( 'free' === get_post_meta( $event->ID, '_event_ticket_options', true ) ) {
                return __( 'Free', 'event-calendar-newsletter' );
            }

            return (string) get_post_meta( $event->ID, '_event_ticket_price', true );
        }

        /**
         * @param int    $post_id
         * @param string $taxonomy
         *
         * @return array
         */
        private function get_terms( $post_id, $taxonomy ) {
            if ( ! taxonomy_exists( $taxonomy ) ) {
                return [];
            }

            $terms = get_the_terms( $post_id, $taxonomy );

            return is_array( $terms ) ? $terms : [];
        }

        public function get_description() {
            return 'WP Event Manager';
        }

        public function get_identifier() {
            return 'wp-event-manager';
        }

        public function is_feed_available() {
            return class_exists( 'WP_Event_Manager' );
        }
    }
}
