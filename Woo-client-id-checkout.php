<?php 
 
 /**
  * Plugin Name: 		WooCommerce Client ID Checkout
  * Plugin URI:        	https://github.com/khadijaHr/
  * Description:       	Ajoute un champ obligatoire "ID Client" au checkout WooCommerce pour les produits de renouvellement, avec gestion des produits incompatibles et contrôles de quantité personnalisés.
  * Version:           	1.0.8
  * Requires at least: 	6.2
  * Requires PHP:      	7.0
  * Author:            	Khadija Har
  * Author URI:        	https://github.com/khadijaHr/
  * License:           	GPL v3 or later
  * License URI:       	https://www.gnu.org/licenses/gpl-3.0.html
 */


function valider_champ_num_id_checkout() {
    $cart = WC()->cart->get_cart();
    $requires_num_id = false;
    
    // Vérifiez si le produit avec l'ID 7901 est dans le panier
    foreach( $cart as $cart_item ) {
        if( $cart_item['product_id'] == 7901 ) {
            $requires_num_id = true;
            break;
        }
    }

    // Si le produit est dans le panier et que le champ est vide, afficher un message d'erreur
    if ( $requires_num_id && empty( $_POST['num_id'] ) ) {
        wc_add_notice( __( 'Le champ "ID Client" est requis pour le produit sélectionné.' ), 'error' );
    }
}
add_action('woocommerce_checkout_process', 'valider_champ_num_id_checkout' );

function ajouter_champ_num_id_checkout( $checkout ) {
    $cart = WC()->cart->get_cart();
    $display_field = false;
    
    foreach( $cart as $cart_item ) {
        if( $cart_item['product_id'] == 7901 ) {
            $display_field = true;
            break;
        }
    }

    if ( $display_field ) {
        echo '<div id="num_id_checkout_field">';
        
        woocommerce_form_field( 'num_id', array(
            'type'          => 'text',
            'class'         => array('num-id-field form-row-wide'),
			'required'      => true,
            'label'         => __('ID Client'),
            'placeholder'   => __('Entrer votre ID Client'),
            ), $checkout->get_value( 'num_id' ));
        echo '</div>';
    }
}
add_action( 'woocommerce_before_checkout_billing_form', 'ajouter_champ_num_id_checkout' );

// Enregistrer la valeur du champ "ID Client" avec la commande
function enregistrer_champ_num_id_checkout( $order_id ) {
    if ( isset( $_POST['num_id'] ) ) {
        update_post_meta( $order_id, '_num_id', sanitize_text_field( $_POST['num_id'] ) );
    }
}
add_action( 'woocommerce_checkout_update_order_meta', 'enregistrer_champ_num_id_checkout' );

// Afficher la valeur du champ "ID Client" dans les détails de la commande dans l'admin
function afficher_champ_num_id_admin_order_meta( $order ) {
    $num_id = get_post_meta( $order->get_id(), '_num_id', true );
    if ( $num_id ) {
        echo '<p><strong>' . __('ID Client') . ':</strong> ' . esc_html( $num_id ) . '</p>';
    }
}
add_action( 'woocommerce_admin_order_data_after_billing_address', 'afficher_champ_num_id_admin_order_meta', 10, 1 );


add_action('woocommerce_before_calculate_totals', 'custom_check_cart_products', 10, 1);

function custom_check_cart_products($cart) {
    // Vérifie si le panier est vide
    if (is_admin() && !defined('DOING_AJAX')) {
        return;
    }

    // ID des produits que vous voulez vérifier
    $product_1_id = 5265; 
    $product_2_id = 7901; 
   
    // Variables pour suivre la présence des produits
    $has_product_1 = false;
    $has_product_2 = false;

    // Variables pour stocker les clés des articles à retirer
    $items_to_remove = array();

    // Parcourir les articles du panier
    foreach ($cart->get_cart() as $cart_item_key => $cart_item) {
        if ($cart_item['product_id'] == $product_1_id) {
            $has_product_1 = true;
        }
        if ($cart_item['product_id'] == $product_2_id) {
            $has_product_2 = true;
        }
    }
    
    // Logique pour retirer les produits du panier
    if ($has_product_1 && $has_product_2) {
        foreach ($cart->get_cart() as $cart_item_key => $cart_item) {
            if ($cart_item['product_id'] == $product_2_id) {
                $items_to_remove[] = $cart_item_key;
            }
            if ($cart_item['product_id'] == $product_1_id) {
                $items_to_remove[] = $cart_item_key;
            }
        }
        
        // Retirer les produits marqués
        foreach ($items_to_remove as $item_key) {
            WC()->cart->remove_cart_item($item_key);
        }

        // Ajouter un message pour l'utilisateur
        wc_add_notice('Un produit a été retiré car l\'autre est déjà dans le panier.', 'notice');
    }
}

// Ajouter des boutons + et - pour ajuster les quantités et un bouton pour supprimer
add_action('woocommerce_review_order_before_cart_contents', 'custom_checkout_quantity_buttons');

function custom_checkout_quantity_buttons() {
    // Charger le panier
    $cart = WC()->cart;

    // Parcourir les produits du panier
    foreach ($cart->get_cart() as $cart_item_key => $cart_item) {
        $product = $cart_item['data'];
        $product_quantity = $cart_item['quantity'];

        // Affichage des boutons + et -
        echo '<div class="checkout-product-controls">';
        echo '<span class="product-name">' . $product->get_name() . '</span>';

        // Bouton pour diminuer la quantité
        echo '<div class="cart-qte"><a href="' . esc_url(wc_get_cart_url()) . '?update_quantity=decrease&cart_item_key=' . $cart_item_key . '" class="button decrease">-</a>';

        // Affichage de la quantité actuelle
        echo '<span class="product-quantity">' . $product_quantity . '</span>';

        // Bouton pour augmenter la quantité
        echo '<a href="' . esc_url(wc_get_cart_url()) . '?update_quantity=increase&cart_item_key=' . $cart_item_key . '" class="button increase">+</a></div>';

        // Bouton pour supprimer le produit
        echo '<a href="' . esc_url(wc_get_cart_url()) . '?remove_item=' . $cart_item_key . '" class="button remove">Supprimer</a>';
        echo '</div>';
    }
}

// Gérer la mise à jour des quantités et la suppression des produits
add_action('template_redirect', 'custom_checkout_update_cart_quantities');

function custom_checkout_update_cart_quantities() {
    if (isset($_GET['update_quantity']) && isset($_GET['cart_item_key'])) {
        $cart_item_key = sanitize_text_field($_GET['cart_item_key']);
        $cart = WC()->cart;

        if ($_GET['update_quantity'] === 'increase') {
            $cart_item = $cart->get_cart_item($cart_item_key);
            $cart->set_quantity($cart_item_key, $cart_item['quantity'] + 1);
        } elseif ($_GET['update_quantity'] === 'decrease') {
            $cart_item = $cart->get_cart_item($cart_item_key);
            $new_quantity = $cart_item['quantity'] - 1;

            // Si la quantité devient 0, le produit est supprimé du panier
            if ($new_quantity <= 0) {
                $cart->remove_cart_item($cart_item_key);
            } else {
                $cart->set_quantity($cart_item_key, $new_quantity);
            }
        }
        // Redirection pour éviter le double traitement
        wp_redirect(wc_get_checkout_url());
        exit;
    }

    if (isset($_GET['remove_item'])) {
        $cart_item_key = sanitize_text_field($_GET['remove_item']);
        WC()->cart->remove_cart_item($cart_item_key);

        // Redirection pour éviter le double traitement
        wp_redirect(wc_get_checkout_url());
        exit;
    }
}
