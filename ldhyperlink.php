<?php
/*
Plugin Name: LDHyperlink
Description: Automatically hyperlinks text that fuzzy matches categories, tags, and post titles on your website.
Version: 2.0
Author: Laurence Dusoswa
*/

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly
}

function ldhyperlink_add_admin_menu() {
    add_options_page(
        'LDHyperlink Settings',
        'LDHyperlink',
        'manage_options',
        'ldhyperlink',
        'ldhyperlink_options_page'
    );
}
add_action('admin_menu', 'ldhyperlink_add_admin_menu');

function ldhyperlink_settings_init() {
    register_setting('ldhyperlink', 'ldhyperlink_settings');
    
    add_settings_section(
        'ldhyperlink_section',
        'Exclusion List Settings',
        'ldhyperlink_settings_section_callback',
        'ldhyperlink'
    );
    
    add_settings_field(
        'ldhyperlink_exclusion_list',
        'Excluded Words/Phrases',
        'ldhyperlink_exclusion_list_render',
        'ldhyperlink',
        'ldhyperlink_section'
    );
}
add_action('admin_init', 'ldhyperlink_settings_init');

function ldhyperlink_exclusion_list_render() {
    $options = get_option('ldhyperlink_settings');
    $exclusion_list = isset($options['ldhyperlink_exclusion_list']) ? $options['ldhyperlink_exclusion_list'] : '';
    ?>
    <textarea name='ldhyperlink_settings[ldhyperlink_exclusion_list]' rows='15' cols='50' style='width: 100%; max-width: 600px;'><?php echo esc_textarea($exclusion_list); ?></textarea>
    <p class="description">Enter one word or phrase per line. These will not be linked by the hyperlinker.</p>
    <?php
}

function ldhyperlink_settings_section_callback() {
    echo 'Manage words and phrases that should not be automatically linked.';
}

function ldhyperlink_options_page() {
    ?>
    <div class="wrap">
        <h1>LDHyperlink Settings</h1>
        <form action='options.php' method='post'>
            <?php
            settings_fields('ldhyperlink');
            do_settings_sections('ldhyperlink');
            submit_button();
            ?>
        </form>
    </div>
    <?php
}

function ldhyperlink_get_exclusion_list() {
    $options = get_option('ldhyperlink_settings');
    $exclusion_text = isset($options['ldhyperlink_exclusion_list']) ? $options['ldhyperlink_exclusion_list'] : '';
    
    if (empty($exclusion_text)) {
        $default_exclusions = array(
            'racing',
            'racers',
            'sim racing',
            'digital',
            'upgrade',
            'direct',
            'for sim racing',
            'how to',
            'article',
            'Plus',
            'quick',
            'guide',
            'technology'
        );
        return array_map('strtolower', $default_exclusions);
    }
    
    $lines = explode("\n", $exclusion_text);
    $exclusions = array();
    foreach ($lines as $line) {
        $line = trim($line);
        if (!empty($line)) {
            $exclusions[] = strtolower($line);
        }
    }
    return $exclusions;
}

function ldhyperlink_content($content) {
    global $post;
    
    // Don't process if we're in the current post (avoid self-linking)
    $current_post_id = isset($post->ID) ? $post->ID : 0;
    
    // Protect existing links and HTML tags by replacing them with placeholders
    $protected_content = array();
    $placeholder_index = 0;
    
    // Protect existing <a> tags (entire link including content)
    $content = preg_replace_callback(
        '/<a\s[^>]*>.*?<\/a>/is',
        function($matches) use (&$protected_content, &$placeholder_index) {
            $placeholder = '___PROTECTED_LINK_' . $placeholder_index . '___';
            $protected_content[$placeholder] = $matches[0];
            $placeholder_index++;
            return $placeholder;
        },
        $content
    );
    
    // Protect other HTML tags
    $content = preg_replace_callback(
        '/<[^>]+>/s',
        function($matches) use (&$protected_content, &$placeholder_index) {
            $placeholder = '___PROTECTED_TAG_' . $placeholder_index . '___';
            $protected_content[$placeholder] = $matches[0];
            $placeholder_index++;
            return $placeholder;
        },
        $content
    );
    
    // Get categories (priority 1)
    $categories = get_terms( array(
        'taxonomy' => 'category',
        'hide_empty' => false,
    ) );
    
    // Get tags (priority 2)
    $tags = get_terms( array(
        'taxonomy' => 'post_tag',
        'hide_empty' => false,
    ) );
    
    // Get all published posts (priority 3, excluding current post)
    $posts = get_posts( array(
        'post_type' => 'post',
        'post_status' => 'publish',
        'numberposts' => -1,
        'exclude' => $current_post_id,
    ) );
    
    // Combine into prioritized array
    $items_to_link = array();
    
    // Add categories first (highest priority)
    foreach ( $categories as $term ) {
        $items_to_link[] = array(
            'name' => $term->name,
            'link' => get_term_link( $term ),
            'type' => 'category',
            'priority' => 1
        );
    }
    
    // Add tags second
    foreach ( $tags as $term ) {
        $items_to_link[] = array(
            'name' => $term->name,
            'link' => get_term_link( $term ),
            'type' => 'tag',
            'priority' => 2
        );
    }
    
    // Add posts last (lowest priority)
    foreach ( $posts as $post_item ) {
        $items_to_link[] = array(
            'name' => $post_item->post_title,
            'link' => get_permalink( $post_item->ID ),
            'type' => 'post',
            'priority' => 3
        );
    }
    
    // Sort by priority first, then by length (longest first)
    usort($items_to_link, function($a, $b) {
        if ($a['priority'] !== $b['priority']) {
            return $a['priority'] - $b['priority'];
        }
        return strlen($b['name']) - strlen($a['name']);
    });
    
    // Track what we've already linked to avoid duplicate links
    $already_linked = array();
    
    // Get exclusion list
    $exclusion_list = ldhyperlink_get_exclusion_list();
    
    // Process each item with fuzzy matching
    foreach ( $items_to_link as $item ) {
        $name = $item['name'];
        $link = $item['link'];
        
        // Skip if already linked
        if (in_array(strtolower($name), $already_linked)) {
            continue;
        }
        
        // Generate all possible variations to match
        $variations = array($name);
        
        // Add plural/singular variations
        if (substr($name, -1) === 's') {
            $variations[] = substr($name, 0, -1);
        } else {
            $variations[] = $name . 's';
        }
        
        // For multi-word phrases, also try individual words and partial phrases
        $words = explode(' ', $name);
        if (count($words) > 1) {
            // Add each individual word
            foreach ($words as $word) {
                if (strlen($word) > 3) { // Only add words longer than 3 chars
                    $variations[] = $word;
                    // Add plural/singular of individual words
                    if (substr($word, -1) === 's') {
                        $variations[] = substr($word, 0, -1);
                    } else {
                        $variations[] = $word . 's';
                    }
                }
            }
            
            // Add partial phrases (e.g., "sequential shift" from "sequential shifters")
            for ($i = 0; $i < count($words); $i++) {
                for ($j = $i + 1; $j <= count($words); $j++) {
                    $partial = implode(' ', array_slice($words, $i, $j - $i));
                    if ($partial !== $name && strlen($partial) > 3) {
                        $variations[] = $partial;
                        // Add plural/singular of partial phrases
                        if (substr($partial, -1) === 's') {
                            $variations[] = substr($partial, 0, -1);
                        } else {
                            $variations[] = $partial . 's';
                        }
                    }
                }
            }
        }
        
        // Remove duplicates and sort by length (longest first)
        $variations = array_unique($variations);
        usort($variations, function($a, $b) {
            return strlen($b) - strlen($a);
        });
        
        // Try each variation
        $matched = false;
        foreach ($variations as $variation) {
            // Skip if this variation was already linked
            if (in_array(strtolower($variation), $already_linked)) {
                continue;
            }
            
            // Skip if this variation is in the exclusion list
            if (in_array(strtolower($variation), $exclusion_list)) {
                continue;
            }
            
            $escaped_variation = preg_quote($variation, '/');
            $pattern = '/\b(' . $escaped_variation . ')\b/i';
            
            if (preg_match($pattern, $content)) {
                // Create the new link
                $new_link = '<a href="' . esc_url($link) . '" class="auto-link" title="' . esc_attr($name) . '">$1</a>';
                
                // Replace the text with the link
                $content = preg_replace(
                    $pattern,
                    $new_link,
                    $content,
                    1
                );
                
                // Immediately protect this newly created link
                $content = preg_replace_callback(
                    '/<a\s[^>]*class="auto-link"[^>]*>.*?<\/a>/is',
                    function($matches) use (&$protected_content, &$placeholder_index) {
                        // Only protect if not already protected
                        if (!in_array($matches[0], $protected_content)) {
                            $placeholder = '___PROTECTED_LINK_' . $placeholder_index . '___';
                            $protected_content[$placeholder] = $matches[0];
                            $placeholder_index++;
                            return $placeholder;
                        }
                        return $matches[0];
                    },
                    $content
                );
                
                $already_linked[] = strtolower($variation);
                $matched = true;
                break;
            }
        }
        
        if ($matched) {
            $already_linked[] = strtolower($name);
        }
    }
    
    // Restore protected content (links and HTML tags)
    foreach ($protected_content as $placeholder => $original) {
        $content = str_replace($placeholder, $original, $content);
    }
    
    return $content;
}

// Hook into the 'the_content' filter to apply the text hyperlinking
add_filter( 'the_content', 'ldhyperlink_content' );
