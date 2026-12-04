# Request- und Aktionsinventar

Generiert mit `python tools/build-inventory.py`. Literale GET/POST/FILES/COOKIE/REQUEST-Felder je Methode und case-Labels aus deren Quelltext. Dynamische Schlüssel, indirekte Aufrufe und JavaScript sind nicht vollständig erfasst. Labels können auch interne Schalter sein. Kein Berechtigungs- oder Erreichbarkeitsnachweis.

| Methode / Quelle | Request-Felder | case-Labels |
|---|---|---|
| [autoresponses_edit](../admin/class-h3-mgmt-admin-emails.php#L35) | `GET:tab`, `GET:todo`, `POST:submitted` |  |
| [control](../admin/class-h3-mgmt-admin-races.php#L30) | `GET:id`, `GET:todo`, `POST:submitted` |  |
| [edit](../admin/class-h3-mgmt-admin-races.php#L83) | `POST:cor_event_revision`, `POST:submitted` |  |
| [fields](../admin/class-h3-mgmt-admin-races.php#L109) | `POST:submitted` |  |
| [sponsors_control](../admin/class-h3-mgmt-admin-sponsors.php#L23) | `GET:bulk`, `GET:id`, `GET:method`, `GET:todo`, `POST:accound_id`, `POST:address_additional`, `POST:bank_id`, `POST:bank_name`, `POST:city`, `POST:country`, `POST:debit_confirmation`, `POST:display_name`, `POST:donation`, `POST:email`, `POST:first_name`, `POST:language`, `POST:last_name`, `POST:message`, `POST:method`, `POST:owner_link`, `POST:owner_pic`, `POST:paid`, `POST:race_id`, `POST:receipt`, `POST:street`, `POST:team_id`, `POST:type`, `POST:var_show`, `POST:zip_code` | `bulk-delete`, `bulk-hide`, `bulk-paid`, `bulk-show`, `bulk-unpaid`, `delete`, `hide`, `paid`, `save`, `show`, `unpaid` |
| [sponsors_list](../admin/class-h3-mgmt-admin-sponsors.php#L486) | `GET:order`, `GET:orderby` |  |
| [add_values](../admin/class-h3-mgmt-admin-sponsors.php#L897) | `GET:id`, `POST:submitted` |  |
| [sponsors_edit](../admin/class-h3-mgmt-admin-sponsors.php#L917) | `POST:submitted` |  |
| [statistics](../admin/class-h3-mgmt-admin-statistics.php#L17) | `POST:race_id` |  |
| [page](../includes/class-h3-mgmt-maintenance.php#L42) | `POST:apply`, `POST:race` |  |
| [ajax_upload](../includes/class-h3-mgmt-media.php#L67) | `POST:race` |  |
| [save_extra_profile_fields](../includes/class-h3-mgmt-profile.php#L144) | `POST:_wpnonce`, `POST:deleteme` |  |
| [ranking_table](../includes/class-h3-mgmt-races.php#L910) | `GET:ranking_route` |  |
| [post](../includes/class-h3-mgmt-security.php#L26) | `POST:cor_mgmt_nonce` |  |
| [donation_nonce](../includes/class-h3-mgmt-security.php#L44) | `COOKIE:client_token` |  |
| [donation_request](../includes/class-h3-mgmt-security.php#L49) | `COOKIE:client_token`, `GET:donation_client_reference` |  |
| [admin_request](../includes/class-h3-mgmt-security.php#L120) | `GET:bulk`, `GET:id`, `GET:todo`, `POST:bulk`, `POST:id`, `POST:race_id`, `POST:route_id`, `POST:submitted`, `POST:team_id`, `POST:todo` |  |
| [ranking_request](../includes/class-h3-mgmt-security.php#L240) | `POST:route`, `POST:stage` |  |
| [sponsoring_section_output](../includes/class-h3-mgmt-sponsors.php#L714) | `GET:type`, `POST:donation_client_reference` |  |
| [add_values](../includes/class-h3-mgmt-sponsors.php#L1268) | `GET:id`, `POST:submitted` |  |
| [donation_selector](../includes/class-h3-mgmt-sponsors.php#L1415) | `POST:donation`, `POST:thumbs` |  |
| [make_form](../includes/class-h3-mgmt-sponsors.php#L1467) | `GET:amount`, `GET:donation_client_reference` |  |
| [validate_submit](../includes/class-h3-mgmt-sponsors.php#L1634) | `GET:method`, `POST:address`, `POST:debit_confirmation`, `POST:email`, `POST:first_name`, `POST:last_name`, `POST:team_id` |  |
| [__construct](../includes/class-h3-mgmt-sponsors.php#L1889) | `COOKIE:client_token` |  |
| [is_invitation](../includes/class-h3-mgmt-teams.php#L872) | `GET:invitation`, `POST:invitation` |  |
| [handle_invitation](../includes/class-h3-mgmt-teams.php#L902) | `GET:invitation`, `POST:invitation` |  |
| [team_section](../includes/class-h3-mgmt-teams.php#L1090) | `POST:submitted` |  |
| [primary_user_section](../includes/class-h3-mgmt-teams.php#L1241) | `POST:submitted` |  |
| [invitations_section](../includes/class-h3-mgmt-teams.php#L1344) | `POST:form_submitted` |  |
| [route_section](../includes/class-h3-mgmt-teams.php#L1456) | `POST:route_id`, `POST:submitted` |  |
| [team_homework](../includes/class-h3-mgmt-teams.php#L1532) | `GET:todo`, `POST:todo` |  |
| [display_teams](../includes/class-h3-mgmt-teams.php#L1863) | `GET:id` |  |
| [team_overview](../includes/class-h3-mgmt-teams.php#L2224) | `GET:todo` |  |
| [validate_submit](../includes/class-h3-mgmt-teams.php#L2355) | `POST:address`, `POST:first_name`, `POST:last_name`, `POST:team_name` |  |
| [save_dashboard](../includes/class-h3-mgmt-teams.php#L2386) | `POST:submitted` |  |
| [table_order](../includes/class-h3-mgmt-utilities.php#L189) | `GET:order`, `GET:orderby` |  |
| [insertUpdateDeleteMessage](../includes/class-h3-mgmt-xchange.php#L15) | `POST:address` |  |
| [register](../src/WordPress/ArchiveBoundary.php#L28) | `POST:operation` |  |
| [page](../src/WordPress/ArchiveBoundary.php#L121) | `GET:snapshot` |  |
| [render](../src/WordPress/ArchiveFrontend.php#L89) | `GET:id`, `GET:ranking_route` |  |
| [register](../src/WordPress/BroadcastAdmin.php#L16) | `GET:page` |  |
| [compose](../src/WordPress/BroadcastAdmin.php#L144) | `GET:email`, `POST:mode` |  |
| [page](../src/WordPress/BroadcastAdmin.php#L201) | `GET:campaign_id`, `GET:campaign_page`, `GET:recipient_page` |  |
| [register](../src/WordPress/CommunicationAdmin.php#L16) | `GET:page` |  |
| [submit](../src/WordPress/CommunicationAdmin.php#L54) | `POST:enabled` |  |
| [page](../src/WordPress/CommunicationAdmin.php#L78) | `GET:race_id` |  |
| [event](../src/WordPress/CommunicationAdmin.php#L122) | `GET:language`, `GET:template_action` |  |
| [copyPreview](../src/WordPress/CommunicationAdmin.php#L179) | `GET:replace_existing`, `GET:source_id` |  |
| [submit](../src/WordPress/DonationAdmin.php#L29) | `POST:donation_ids`, `POST:remove_image`, `POST:revisions`, `POST:visible` |  |
| [page](../src/WordPress/DonationAdmin.php#L68) | `GET:donation_id` |  |
| [listing](../src/WordPress/DonationAdmin.php#L131) | `GET:after` |  |
| [render](../src/WordPress/DonationFrontend.php#L24) | `COOKIE:client_token`, `FILES:owner_pic`, `GET:id`, `GET:type`, `POST:new`, `POST:submitted` |  |
| [mutate](../src/WordPress/EventAdmin.php#L34) | `GET:bulk` |  |
| [render](../src/WordPress/EventList.php#L30) | `GET:country_filter`, `GET:event_page`, `GET:number_filter`, `GET:order`, `GET:orderby`, `GET:race_filter`, `GET:route_filter` |  |
| [result](../src/WordPress/ExchangeBoundary.php#L40) | `POST:submitted` |  |
| [shortcode](../src/WordPress/ExchangeBoundary.php#L59) | `GET:exchange_page` |  |
| [page](../src/WordPress/ExchangeBoundary.php#L99) | `GET:exchange_page` |  |
| [page](../src/WordPress/MailQueueAdmin.php#L59) | `GET:message_id`, `GET:queue_page`, `GET:race_id`, `POST:message_id`, `POST:race_id` |  |
| [prepare](../src/WordPress/ProfileAvatar.php#L60) | `FILES:cor_profile_avatar` |  |
| [control](../src/WordPress/ResultFrontend.php#L13) | `GET:cor_result_route`, `GET:stage`, `POST:submitted` |  |
| [table](../src/WordPress/ResultFrontend.php#L112) | `GET:ranking_route` |  |
| [request](../src/WordPress/SchemaTools.php#L27) | `POST:backup`, `POST:exchange_fingerprint`, `POST:fingerprint`, `POST:nonce`, `POST:operation`, `POST:quiesced`, `POST:run_id` |  |
| [register](../src/WordPress/SitePages.php#L22) | `GET:page`, `GET:race_id`, `POST:race_id` |  |
| [submit](../src/WordPress/SitePages.php#L145) | `POST:cor_mgmt_nonce`, `POST:kind`, `POST:page_id`, `POST:page_operation`, `POST:race_id` |  |
| [render](../src/WordPress/SitePages.php#L236) | `GET:cor_pages_saved` |  |
| [control](../src/WordPress/TeamAdmin.php#L13) | `GET:bulk`, `GET:id`, `GET:todo` |  |
| [save](../src/WordPress/TeamAdmin.php#L51) | `FILES:team_pic`, `POST:route_id` |  |
| [form](../src/WordPress/TeamAdmin.php#L97) | `GET:race_id`, `POST:race_id` |  |
| [listing](../src/WordPress/TeamAdmin.php#L147) | `GET:complete_filter`, `GET:direction`, `GET:race_filter`, `GET:route_filter`, `GET:sort`, `GET:team_page` |  |
| [profileInput](../src/WordPress/TeamBoundary.php#L57) | `POST:birthday`, `POST:birthday-day`, `POST:birthday-month`, `POST:birthday-year` |  |
| [emails](../src/WordPress/TeamBoundary.php#L111) | `POST:invitations` |  |
| [save](../src/WordPress/TeamBoundary.php#L136) | `FILES:team_pic`, `POST:route_id` |  |
| [dashboard](../src/WordPress/TeamFrontend.php#L40) | `GET:invitation`, `POST:submitted`, `POST:todo` |  |
| [render](../src/WordPress/TeamFrontend.php#L98) | `GET:invitation`, `POST:cor_profile_only`, `POST:invitation`, `POST:submitted`, `POST:todo` |  |
| [serve](../src/WordPress/TeamPortal.php#L25) | `GET:race_id` |  |
| [race](../src/WordPress/TickerBoundary.php#L86) | `GET:ticker_race` |  |
| [form](../src/WordPress/TickerBoundary.php#L190) | `POST:message` |  |
| [feed](../src/WordPress/TickerBoundary.php#L356) | `GET:min`, `GET:page_id`, `GET:ticker_page`, `GET:ticker_route` |  |
| [queryRace](../src/WordPress/TickerBoundary.php#L474) | `GET:race`, `POST:race` |  |
| [page](../src/WordPress/TickerBoundary.php#L491) | `GET:ticker_page` |  |
| [output](../templates/class-h3-mgmt-admin-form.php#L69) | `GET:page` |  |
| [__construct](../templates/class-h3-mgmt-admin-table.php#L73) | `GET:order`, `GET:orderby` |  |
| [output](../templates/class-h3-mgmt-admin-table.php#L122) | `GET:filter_name0`, `GET:order`, `GET:orderby`, `GET:page` |  |
| [get_filtered_rows](../templates/class-h3-mgmt-admin-table.php#L910) | `GET:filter_name0` |  |

Nicht ausführen: Ein Aufruf kann schreiben, Mails auslösen oder Medien ändern. Referenztests müssen synthetische Daten verwenden und echte Seiteneffekte verhindern.
