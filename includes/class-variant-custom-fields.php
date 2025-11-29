<?php
/**
 * Custom fields for WooCommerce product variants
 */

if (!defined('ABSPATH')) {
    exit;
}

class SR_Variant_Custom_Fields {
    
    private static $instance = null;
    
    private $custom_fields = array(
        'per_box' => array(
            'label' => 'Per Box',
            'type' => 'number',
            'description' => 'Quantity per box',
        ),
        'per_case' => array(
            'label' => 'Per Case',
            'type' => 'text',
            'description' => 'Quantity per case',
        ),
        'lbs_per_100' => array(
            'label' => 'Lbs Per 100',
            'type' => 'number',
            'description' => 'Weight in pounds per 100 pieces',
            'step' => '0.01',
        ),
        'piece_per_lbs' => array(
            'label' => 'Pieces Per Lb',
            'type' => 'number',
            'description' => 'Number of pieces per pound',
            'step' => '0.01',
        ),
    );
    
    public static function instance() {
        if (is_null(self::$instance)) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    public function __construct() {
        add_action('woocommerce_variation_options_pricing', array($this, 'add_variation_fields'), 10, 3);
        add_action('woocommerce_save_product_variation', array($this, 'save_variation_fields'), 10, 2);
        add_action('woocommerce_available_variation', array($this, 'add_fields_to_variation_data'));
        add_filter('woocommerce_variation_description', array($this, 'display_variation_custom_data'), 10, 2);
        
        // Add variation filtering
        add_action('wp_footer', array($this, 'add_variation_filter_script'));
    }
    
    public function add_variation_fields($loop, $variation_data, $variation) {
        $variation_id = $variation->ID;
        
        echo '<div class="sr-variant-custom-fields" style="margin-top: 15px; padding: 10px; background: #f9f9f9; border: 1px solid #ddd;">';
        echo '<h4 style="margin-top: 0;">Additional Product Information</h4>';
        
        foreach ($this->custom_fields as $key => $field) {
            $field_name = '_' . $key;
            $value = get_post_meta($variation_id, $field_name, true);
            
            woocommerce_wp_text_input(array(
                'id' => $field_name . '[' . $loop . ']',
                'name' => $field_name . '[' . $loop . ']',
                'value' => $value,
                'label' => $field['label'],
                'desc_tip' => true,
                'description' => $field['description'],
                'type' => $field['type'],
                'custom_attributes' => isset($field['step']) ? array('step' => $field['step']) : array(),
                'wrapper_class' => 'form-row form-row-first',
            ));
        }
        
        echo '</div>';
    }
    
    public function save_variation_fields($variation_id, $loop) {
        foreach ($this->custom_fields as $key => $field) {
            $field_name = '_' . $key;
            
            if (isset($_POST[$field_name][$loop])) {
                $value = sanitize_text_field($_POST[$field_name][$loop]);
                update_post_meta($variation_id, $field_name, $value);
            }
        }
    }
    
    public function add_fields_to_variation_data($variation_data) {
        $variation_id = $variation_data['variation_id'];
        
        foreach ($this->custom_fields as $key => $field) {
            $field_name = '_' . $key;
            $value = get_post_meta($variation_id, $field_name, true);
            $variation_data[$key] = $value;
        }
        
        return $variation_data;
    }
    
    public function display_variation_custom_data($description, $variation) {
        $variation_id = $variation->get_id();
        
        $output = array();
        
        foreach ($this->custom_fields as $key => $field) {
            $field_name = '_' . $key;
            $value = get_post_meta($variation_id, $field_name, true);
            
            if (!empty($value)) {
                $output[] = '<strong>' . esc_html($field['label']) . ':</strong> ' . esc_html($value);
            }
        }
        
        if (!empty($output)) {
            $custom_info = '<div class="sr-variant-info" style="margin-top: 10px; font-size: 0.9em;">';
            $custom_info .= implode('<br>', $output);
            $custom_info .= '</div>';
            
            $description .= $custom_info;
        }
        
        return $description;
    }
    
    public static function get_field($variation_id, $field_key) {
        return get_post_meta($variation_id, '_' . $field_key, true);
    }
    
    /**
     * Add JavaScript to filter variation dropdowns based on available combinations
     */
    public function add_variation_filter_script() {
        if (!is_product()) {
            return;
        }
        
        global $product;
        if (!$product || !$product->is_type('variable')) {
            return;
        }
        
        // Get all available variations
        $available_variations = $product->get_available_variations();
        
        if (empty($available_variations)) {
            return;
        }
        
        // Build a simpler data structure
        $variations_data = array();
        foreach ($available_variations as $variation) {
            if (!$variation['is_in_stock'] || !$variation['variation_is_active']) {
                continue;
            }
            $variations_data[] = $variation['attributes'];
        }
        
        if (empty($variations_data)) {
            return;
        }
        ?>
        <script type="text/javascript">
        jQuery(document).ready(function($) {
            var variationsData = <?php echo json_encode($variations_data); ?>;
            var $form = $('form.variations_form');
            
            if (!$form.length || !variationsData || variationsData.length === 0) {
                return;
            }
            
            // Store original options
            var originalOptions = {};
            $form.find('.variations select').each(function() {
                var attrName = $(this).attr('name');
                originalOptions[attrName] = [];
                $(this).find('option').each(function() {
                    if ($(this).val()) {
                        originalOptions[attrName].push({
                            value: $(this).val(),
                            text: $(this).text()
                        });
                    }
                });
            });
            
            function filterOptions() {
                var currentSelections = {};
                
                // Get current selections
                $form.find('.variations select').each(function() {
                    var attrName = $(this).attr('name');
                    var value = $(this).val();
                    if (value) {
                        currentSelections[attrName] = value;
                    }
                });
                
                // For each dropdown, find valid options
                $form.find('.variations select').each(function() {
                    var $select = $(this);
                    var attrName = $select.attr('name');
                    var currentValue = $select.val();
                    var validValues = [];
                    
                    // Check each variation
                    variationsData.forEach(function(variation) {
                        // Check if variation matches current selections (excluding this attribute)
                        var matches = true;
                        for (var attr in currentSelections) {
                            if (attr === attrName) {
                                continue;
                            }
                            if (variation[attr] && variation[attr] !== currentSelections[attr]) {
                                matches = false;
                                break;
                            }
                        }
                        
                        // If it matches, this variation's value is valid
                        if (matches && variation[attrName]) {
                            if (validValues.indexOf(variation[attrName]) === -1) {
                                validValues.push(variation[attrName]);
                            }
                        }
                    });
                    
                    // Disable options that aren't valid
                    $select.find('option').each(function() {
                        var $option = $(this);
                        var optionValue = $option.val();
                        
                        if (!optionValue) {
                            return; // Skip empty option
                        }
                        
                        if (validValues.indexOf(optionValue) === -1) {
                            $option.prop('disabled', true).hide();
                        } else {
                            $option.prop('disabled', false).show();
                        }
                    });
                    
                    // If current value is no longer valid, clear it
                    if (currentValue && validValues.indexOf(currentValue) === -1) {
                        $select.val('').trigger('change');
                    }
                });
            }
            
            // Run on load with a slight delay to ensure WooCommerce is ready
            setTimeout(function() {
                filterOptions();
            }, 100);
            
            // Run whenever a selection changes
            $form.on('change', '.variations select', function() {
                setTimeout(function() {
                    filterOptions();
                }, 50);
            });
            
            // Hook into WooCommerce reset
            $form.on('reset_data', function() {
                $form.find('.variations select option').prop('disabled', false).show();
            });
        });
        </script>
        <?php
    }
}