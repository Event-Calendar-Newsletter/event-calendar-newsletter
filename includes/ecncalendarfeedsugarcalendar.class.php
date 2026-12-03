<?php

if ( ! class_exists( 'ECNCalendarFeedSugarCalendar' ) ) {
    class ECNCalendarFeedSugarCalendar extends ECNCalendarFeed {

        public function get_available_format_tags() {
            return [
                'start_date',
                'start_time',
                'end_date',
                'end_time',
                'title',
                'description',
                'excerpt',
                'all_day',
                'location_name',
                'location_address',
                'location_city',
                'location_state',
                'location_zip',
                'location_country',
                'location_phone',
                'location_website',
                'link',
                'link_url',
                'event_image',
                'event_image_url',
                'categories',
                'category_links',
                'tags',
                'tag_links',
                'colour',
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

            $args = apply_filters(
                'ecn_fetch_events_args-' . $this->get_identifier(),
                [
                    'start_range' => ( new DateTimeImmutable( '@' . $start_date ) )->setTimezone( wp_timezone() ),
                    'end_range' => ( new DateTimeImmutable( '@' . $end_date ) )->setTimezone( wp_timezone() ),
                    'number' => 10000,
                ],
                $start_date,
                $end_date,
                $data
            );

            $events = sugar_calendar_get_events_within_range( $args );

            if ( ! is_array( $events ) || empty( $events ) ) {
                return $retval;
            }

            foreach ( $events as $event ) {
                $occur_begin = strtotime( $event->start );

                if ( $occur_begin < $start_date || $occur_begin > $end_date ) {
                    continue;
                }

                $post_id = $event->object_id;
                $post = $post_id ? get_post( $post_id ) : null;

                $image_url = false;
                if ( $post_id ) {
                    $image_src = wp_get_attachment_image_src( get_post_thumbnail_id( $post_id ), apply_filters( 'ecn_image_size', 'medium', $post_id ) );

                    if ( ! empty( $image_src ) ) {
                        $image_url = $image_src[0];
                    }
                }

                $title = $post ? $post->post_title : $event->title;
                $description = $post ? $post->post_content : $event->content;
                $excerpt = $post ? $post->post_excerpt : '';
                $location = $this->get_location_from_event( $event );
                $colour = function_exists( 'sugar_calendar_get_event_color' ) ? sugar_calendar_get_event_color( $post_id ) : '';

                if ( empty( $colour ) || 'none' === $colour ) {
                    $colour = '';
                }

                $retval[] = new ECNCalendarEvent( apply_filters( 'ecn_create_calendar_event_args-' . $this->get_identifier(), [
                    'plugin' => $this->get_identifier(),
                    'start_date' => $event->start,
                    'end_date' => $event->end,
                    'published_date' => $post ? get_the_date( 'Y-m-d H:i:s', $post ) : $event->date_created,
                    'title' => stripslashes_deep( $title ),
                    'description' => stripslashes_deep( $description ),
                    'excerpt' => stripslashes_deep( $excerpt ),
                    'categories' => $this->get_event_terms( $post_id, $this->get_calendar_taxonomy_id() ),
                    'tags' => $this->get_event_terms( $post_id, $this->get_tag_taxonomy_id() ),
                    'location_name' => $location['location_name'],
                    'location_address' => $location['location_address'],
                    'location_city' => $location['location_city'],
                    'location_state' => $location['location_state'],
                    'location_zip' => $location['location_zip'],
                    'location_country' => $location['location_country'],
                    'location_phone' => $location['location_phone'],
                    'location_website' => $location['location_website'],
                    'link' => $post_id ? get_permalink( $post_id ) : '',
                    'event_image_url' => $image_url,
                    'event_image_alt' => $title,
                    'all_day' => $event->is_all_day(),
                    'recurrence_text' => $this->get_recurrence_description( $event ),
                    'colour' => $colour,
                ], $event ) );
            }

            return $this->sort_events_by_start_date( $retval );
        }

        public function get_calendar_taxonomy_id() {
            return function_exists( 'sugar_calendar_get_calendar_taxonomy_id' )
                ? sugar_calendar_get_calendar_taxonomy_id()
                : 'sc_event_category';
        }

        public function get_tag_taxonomy_id() {
            if ( class_exists( '\Sugar_Calendar\Features\Tags\Common\Helpers' ) ) {
                return \Sugar_Calendar\Features\Tags\Common\Helpers::get_tags_taxonomy_id();
            }

            return 'sc_event_tags';
        }

        /**
         * Lite: free-text `$event->location` meta.
         * Pro: structured venue via `sc_get_venue_data()` when venue_id is set.
         *
         * @param \Sugar_Calendar\Event $event
         *
         * @return array
         */
        private function get_location_from_event( $event ) {
            $location = [
                'location_name' => '',
                'location_address' => '',
                'location_city' => '',
                'location_state' => '',
                'location_zip' => '',
                'location_country' => '',
                'location_phone' => '',
                'location_website' => '',
            ];

            $text = ! empty( $event->location ) ? $event->location : '';

            if ( $text ) {
                $location['location_name'] = $text;
                $location['location_address'] = $text;
            }

            if ( empty( $event->venue_id ) || ! function_exists( 'sc_get_venue_data' ) ) {
                return $location;
            }

            $venue = sc_get_venue_data( $event->venue_id );

            if ( empty( $venue ) ) {
                return $location;
            }

            $venue = is_object( $venue ) ? (array) $venue : $venue;

            if ( ! is_array( $venue ) ) {
                return $location;
            }

            $name = $this->venue_field( $venue, [ 'name', 'title' ] );
            $address = $this->venue_field( $venue, [ 'address', 'street' ] );
            $city = $this->venue_field( $venue, [ 'city' ] );
            $state = $this->venue_field( $venue, [ 'state', 'region', 'province' ] );
            $zip = $this->venue_field( $venue, [ 'zip', 'postal_code', 'postcode' ] );
            $country = $this->venue_field( $venue, [ 'country' ] );
            $phone = $this->venue_field( $venue, [ 'phone' ] );
            $website = $this->venue_field( $venue, [ 'website', 'url' ] );

            if ( $name ) {
                $location['location_name'] = $name;
            }

            if ( $address ) {
                $location['location_address'] = $address;
            }

            if ( $city ) {
                $location['location_city'] = $city;
            }

            if ( $state ) {
                $location['location_state'] = $state;
            }

            if ( $zip ) {
                $location['location_zip'] = $zip;
            }

            if ( $country ) {
                $location['location_country'] = $country;
            }

            if ( $phone ) {
                $location['location_phone'] = $phone;
            }

            if ( $website ) {
                $location['location_website'] = $website;
            }

            return $location;
        }

        /**
         * @param array $venue
         * @param array $keys
         *
         * @return string
         */
        private function venue_field( $venue, $keys ) {
            foreach ( $keys as $key ) {
                if ( ! empty( $venue[ $key ] ) && is_scalar( $venue[ $key ] ) ) {
                    return (string) $venue[ $key ];
                }
            }

            return '';
        }

        /**
         * @param int    $post_id
         * @param string $taxonomy
         *
         * @return array
         */
        private function get_event_terms( $post_id, $taxonomy ) {
            if ( ! $post_id || ! $taxonomy || ! taxonomy_exists( $taxonomy ) ) {
                return [];
            }

            $terms = get_the_terms( $post_id, $taxonomy );

            return is_array( $terms ) ? $terms : [];
        }

        /**
         * @param \Sugar_Calendar\Event $event
         *
         * @return string
         */
        private function get_recurrence_description( $event ) {
            if ( empty( $event->recurrence ) ) {
                return '';
            }

            $types = function_exists( 'sugar_calendar_get_recurrence_types' )
                ? sugar_calendar_get_recurrence_types()
                : [];
            $key = strtolower( $event->recurrence );

            if ( isset( $types[ $key ] ) ) {
                return $types[ $key ];
            }

            return ucfirst( $key );
        }

        public function get_description() {
            return 'Sugar Calendar';
        }

        public function get_identifier() {
            return 'sugar-calendar';
        }

        public function is_feed_available() {
            return function_exists( 'sugar_calendar_get_events_within_range' );
        }
    }
}
