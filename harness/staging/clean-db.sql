-- Limpieza de la copia para el sitio temporal (base lauke_staging; la base local no se toca).
SET FOREIGN_KEY_CHECKS=0;
-- 1) Contenido con datos de clientes y basura: pedidos, reembolsos, reservas, gift cards emitidas, consultas, revisiones.
CREATE TEMPORARY TABLE del_ids AS SELECT ID FROM wp_posts WHERE post_type IN ('revision','shop_order','shop_order_refund','shop_order_placehold','yith_booking','gift_card','lauke_consulta','oembed_cache','customize_changeset');
DELETE pm FROM wp_postmeta pm JOIN del_ids d ON d.ID = pm.post_id;
DELETE tr FROM wp_term_relationships tr JOIN del_ids d ON d.ID = tr.object_id;
DELETE c FROM wp_comments c JOIN del_ids d ON d.ID = c.comment_post_ID;
DELETE p FROM wp_posts p JOIN del_ids d ON d.ID = p.ID;
DELETE FROM wp_postmeta WHERE post_id NOT IN (SELECT ID FROM wp_posts);
-- Notas de pedido / logs en comentarios
DELETE FROM wp_comments WHERE comment_type IN ('order_note','webhook_delivery','action_log');
DELETE FROM wp_commentmeta WHERE comment_id NOT IN (SELECT comment_ID FROM wp_comments);
-- 2) Tablas de pedidos (HPOS), clientes, sesiones, tokens y registros.
TRUNCATE wp_wc_orders; TRUNCATE wp_wc_orders_meta; TRUNCATE wp_wc_order_addresses; TRUNCATE wp_wc_order_operational_data;
TRUNCATE wp_wc_order_stats; TRUNCATE wp_wc_order_product_lookup; TRUNCATE wp_wc_order_tax_lookup; TRUNCATE wp_wc_order_coupon_lookup;
TRUNCATE wp_woocommerce_order_items; TRUNCATE wp_woocommerce_order_itemmeta; TRUNCATE wp_wc_customer_lookup;
TRUNCATE wp_woocommerce_sessions; TRUNCATE wp_woocommerce_payment_tokens; TRUNCATE wp_woocommerce_payment_tokenmeta;
TRUNCATE wp_wc_download_log; TRUNCATE wp_woocommerce_downloadable_product_permissions; TRUNCATE wp_wc_reserved_stock; TRUNCATE wp_wc_rate_limits;
TRUNCATE wp_woocommerce_api_keys; TRUNCATE wp_wc_webhooks; TRUNCATE wp_woocommerce_log;
-- YITH Booking: notas, búsqueda, reservas externas, logs
TRUNCATE wp_yith_wcbk_booking_notes; TRUNCATE wp_yith_wcbk_booking_meta_lookup; TRUNCATE wp_yith_wcbk_external_bookings; TRUNCATE wp_yith_wcbk_logs; TRUNCATE wp_yith_wcbk_reserved_bookings; TRUNCATE wp_yith_wcbk_reserved_resources;
-- Formularios / envíos / emails / carritos de Mailchimp
TRUNCATE wp_e_submissions; TRUNCATE wp_e_submissions_values; TRUNCATE wp_e_submissions_actions_log; TRUNCATE wp_e_events; TRUNCATE wp_e_notes; TRUNCATE wp_e_notes_users_relations;
TRUNCATE wp_frmt_form_entry; TRUNCATE wp_frmt_form_entry_meta; TRUNCATE wp_frmt_form_views; TRUNCATE wp_frmt_form_reports;
TRUNCATE wp_mailchimp_carts; TRUNCATE wp_mailchimp_jobs; TRUNCATE wp_wpmailsmtp_debug_events; TRUNCATE wp_wpmailsmtp_tasks_meta;
TRUNCATE wp_user_registration_sessions;
-- Plugins viejos con reservas/pedidos de clientes
TRUNCATE wp_tourmaster_order; TRUNCATE wp_tourmaster_room_order; TRUNCATE wp_tourmaster_room_booking;
TRUNCATE wp_base_bookings; TRUNCATE wp_base_transactions; TRUNCATE wp_jet_apartment_bookings; TRUNCATE wp_jet_bookings_meta; TRUNCATE wp_bkap_api_zapier_log;
-- Colas, logs, caché, backups e importaciones
TRUNCATE wp_actionscheduler_actions; TRUNCATE wp_actionscheduler_logs; TRUNCATE wp_actionscheduler_claims;
TRUNCATE wp_litespeed_url; TRUNCATE wp_litespeed_url_file; TRUNCATE wp_litespeed_img_optming; TRUNCATE wp_litespeed_avatar;
TRUNCATE wp_duplicator_backups; TRUNCATE wp_duplicator_entities; TRUNCATE wp_wpfm_backup; TRUNCATE wp_wp_phpmyadmin_extension__errors_log;
TRUNCATE wp_pmxi_history; TRUNCATE wp_pmxi_files; TRUNCATE wp_pmxi_hash; TRUNCATE wp_pmxi_posts; TRUNCATE wp_pmxe_posts;
TRUNCATE wp_smackcsv_file_events; TRUNCATE wp_smackuci_events; TRUNCATE wp_import_detail_log; TRUNCATE wp_import_log_detail; TRUNCATE wp_bookingpress_export_data_log; TRUNCATE wp_bookingpress_export_log_detail; TRUNCATE wp_bookingpress_import_data_log; TRUNCATE wp_bookingpress_import_detail_log;
-- 3) Usuarios clientes / suscriptores (se crea un admin nuevo en el servidor; los demás se borran ahí con reasignación).
CREATE TEMPORARY TABLE cust_ids AS SELECT user_id AS ID FROM wp_usermeta WHERE meta_key='wp_capabilities' AND (meta_value LIKE '%customer%' OR meta_value LIKE '%subscriber%') AND meta_value NOT LIKE '%administrator%' AND meta_value NOT LIKE '%editor%' AND meta_value NOT LIKE '%shop_manager%';
DELETE um FROM wp_usermeta um JOIN cust_ids c ON c.ID = um.user_id;
DELETE u FROM wp_users u JOIN cust_ids c ON c.ID = u.ID;
-- Tokens de Google Site Kit y sesiones de usuarios
DELETE FROM wp_usermeta WHERE meta_key LIKE 'googlesitekit%' OR meta_key LIKE 'wp_googlesitekit%' OR meta_key='session_tokens' OR meta_key LIKE '%wp_2fa%' OR meta_key LIKE 'wp_2fa%';
-- 4) Transients y caché en opciones
DELETE FROM wp_options WHERE option_name LIKE '\_transient\_%' OR option_name LIKE '\_site\_transient\_%' OR option_name LIKE 'wc\_session\_%';
SET FOREIGN_KEY_CHECKS=1;
