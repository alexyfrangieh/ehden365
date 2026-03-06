<?php
/**
 * Ehden365: Toggle payment gateways by billing country.
 * COD remains available only for Lebanon (LB).
 */
add_filter("woocommerce_available_payment_gateways", "ehden365_payment_gateways_by_country");

function ehden365_payment_gateways_by_country($available_gateways) {
    if (is_admin() || !function_exists("WC") || !WC()->customer) {
        return $available_gateways;
    }

    $customer_country = WC()->customer->get_billing_country();

    if ($customer_country !== "LB" && isset($available_gateways["cod"])) {
        unset($available_gateways["cod"]);
    }

    return $available_gateways;
}
