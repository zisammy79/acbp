<?php
/**
 * Content Planner Page
 *
 * @package Autonomous_Content_Bot
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class ACB_Content_Planner_Page {

	public static function render() {
		self::handle_actions();
		$items = ACB_Content_Planner::get_all_items();
		$stats = ACB_Content_Planner::get_stats();
		$options = get_option( 'acb_settings', array() );
		$show_trend = false;
		$keyword_metrics = array();

		if ( ! empty( $items ) && ! empty( $options['enable_keyword_intelligence'] ) ) {
			$client = new ACB_Google_Ads_Client( $options );
			if ( $client->is_configured() ) {
				$topics = array();
				foreach ( $items as $item ) {
					if ( ! empty( $item['topic'] ) ) {
						$topics[] = $item['topic'];
					}
				}
				$topics = array_values( array_unique( array_filter( $topics ) ) );
				if ( ! empty( $topics ) ) {
					$keyword_metrics = $client->get_keyword_metrics( $topics );
					$show_trend = ! empty( $keyword_metrics );
				}
			}
		}
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Content Planner', 'autonomous-content-bot' ); ?>
				<a href="#" class="page-title-action" id="acb-add-item-btn"><?php esc_html_e( 'Add New', 'autonomous-content-bot' ); ?></a>
			</h1>

			<div class="acb-planner-stats" style="margin: 20px 0; display: flex; gap: 20px; flex-wrap: wrap;">
				<div class="acb-stat-card acb-stat-card--blue">
					<h3 class="acb-stat-card__title"><?php esc_html_e( 'Total Items', 'autonomous-content-bot' ); ?></h3>
					<p class="acb-stat-card__value"><?php echo esc_html( $stats['total'] ); ?></p>
				</div>
				<div class="acb-stat-card acb-stat-card--green">
					<h3 class="acb-stat-card__title"><?php esc_html_e( 'Pending', 'autonomous-content-bot' ); ?></h3>
					<p class="acb-stat-card__value"><?php echo esc_html( $stats['pending'] ); ?></p>
				</div>
				<div class="acb-stat-card acb-stat-card--yellow">
					<h3 class="acb-stat-card__title"><?php esc_html_e( 'Overdue', 'autonomous-content-bot' ); ?></h3>
					<p class="acb-stat-card__value"><?php echo esc_html( $stats['overdue'] ); ?></p>
				</div>
				<div class="acb-stat-card acb-stat-card--gray">
					<h3 class="acb-stat-card__title"><?php esc_html_e( 'Generated', 'autonomous-content-bot' ); ?></h3>
					<p class="acb-stat-card__value"><?php echo esc_html( $stats['generated'] ); ?></p>
				</div>
			</div>
			<?php if ( $stats['pending'] > 0 ) : ?>
				<p style="margin: 0 0 20px 0;"><strong><?php echo esc_html( $stats['pending'] ); ?></strong> <?php esc_html_e( 'items ready to generate', 'autonomous-content-bot' ); ?></p>
			<?php endif; ?>

			<div id="acb-item-modal" style="display: none;">
				<form method="post" action="">
					<?php wp_nonce_field( 'acb_planner_action', 'acb_planner_nonce' ); ?>
					<input type="hidden" name="acb_action" value="add_item">
					<input type="hidden" name="item_id" id="acb-item-id" value="">
					<table class="form-table">
						<tr>
							<th scope="row">
								<label for="acb-topic"><?php esc_html_e( 'Topic', 'autonomous-content-bot' ); ?></label>
								<span class="acb-tooltip-icon">?<span class="acb-tooltip"><?php esc_html_e( 'Enter the main topic or title for your content. This will be used to generate a targeted article.', 'autonomous-content-bot' ); ?></span></span>
							</th>
							<td>
								<input type="text" id="acb-topic" name="topic" class="regular-text" required placeholder="<?php esc_attr_e( 'e.g., "10 Tips for Better SEO"', 'autonomous-content-bot' ); ?>">
								<p class="description"><?php esc_html_e( 'Be specific - better topics lead to better articles.', 'autonomous-content-bot' ); ?></p>
							</td>
						</tr>
						<tr>
							<th scope="row">
								<label for="acb-target-date"><?php esc_html_e( 'Target Date', 'autonomous-content-bot' ); ?></label>
								<span class="acb-tooltip-icon">?<span class="acb-tooltip"><?php esc_html_e( 'When should this content be generated? Items past their target date will be marked as overdue.', 'autonomous-content-bot' ); ?></span></span>
							</th>
							<td><input type="date" id="acb-target-date" name="target_date" required></td>
						</tr>
						<tr>
							<th scope="row">
								<label for="acb-notes"><?php esc_html_e( 'Notes', 'autonomous-content-bot' ); ?></label>
								<span class="acb-tooltip-icon">?<span class="acb-tooltip"><?php esc_html_e( 'Add keywords to target, tone preferences, or specific points to cover. These notes help guide content generation.', 'autonomous-content-bot' ); ?></span></span>
							</th>
							<td>
								<textarea id="acb-notes" name="notes" rows="3" class="large-text" placeholder="<?php esc_attr_e( 'Optional: Add keywords, tone, or specific requirements...', 'autonomous-content-bot' ); ?>"></textarea>
								<p class="description"><?php esc_html_e( 'Additional context for the AI when generating this content.', 'autonomous-content-bot' ); ?></p>
							</td>
						</tr>
					</table>
					<p class="submit">
						<button type="submit" class="button button-primary"><?php esc_html_e( 'Save Item', 'autonomous-content-bot' ); ?></button>
						<button type="button" class="button" onclick="tb_remove();"><?php esc_html_e( 'Cancel', 'autonomous-content-bot' ); ?></button>
					</p>
				</form>
			</div>

			<table class="wp-list-table widefat fixed striped">
				<thead>
					<tr>
						<th style="width: 30%;">
							<?php esc_html_e( 'Topic', 'autonomous-content-bot' ); ?>
							<span class="acb-tooltip-icon">?<span class="acb-tooltip"><?php esc_html_e( 'The main subject for the article. Click "Generate Now" to create content for any topic.', 'autonomous-content-bot' ); ?></span></span>
						</th>
						<th style="width: 15%;">
							<?php esc_html_e( 'Target Date', 'autonomous-content-bot' ); ?>
							<span class="acb-tooltip-icon">?<span class="acb-tooltip"><?php esc_html_e( 'Scheduled date for this content. Overdue items are highlighted.', 'autonomous-content-bot' ); ?></span></span>
						</th>
						<?php if ( $show_trend ) : ?>
							<th style="width: 10%;">
								<?php esc_html_e( 'Trend', 'autonomous-content-bot' ); ?>
							</th>
						<?php endif; ?>
						<th style="width: 10%;">
							<?php esc_html_e( 'Status', 'autonomous-content-bot' ); ?>
							<span class="acb-tooltip-icon">?<span class="acb-tooltip"><?php esc_html_e( 'Pending = waiting to generate. Generated = article created (click "View Post" to see it).', 'autonomous-content-bot' ); ?></span></span>
						</th>
						<th style="width: 25%;"><?php esc_html_e( 'Notes', 'autonomous-content-bot' ); ?></th>
						<th style="width: 20%;"><?php esc_html_e( 'Actions', 'autonomous-content-bot' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php if ( empty( $items ) ) : ?>
						<tr><td colspan="<?php echo $show_trend ? 6 : 5; ?>" style="text-align: center; padding: 40px;">
							<?php esc_html_e( 'No planned content items. Click "Add New" to create one.', 'autonomous-content-bot' ); ?>
						</td></tr>
					<?php else : ?>
						<?php foreach ( $items as $item ) :
							$is_overdue = $item['status'] === 'pending' && $item['target_date'] < current_time( 'Y-m-d' );
							$row_class = $is_overdue ? 'style="background-color: #fff8e5;"' : '';
						?>
							<tr <?php echo $row_class; ?>>
								<td>
									<strong><?php echo esc_html( $item['topic'] ); ?></strong>
									<?php if ( $item['post_id'] > 0 ) : ?>
										<br><small><a href="<?php echo esc_url( get_edit_post_link( $item['post_id'] ) ); ?>" target="_blank">
											<?php esc_html_e( 'View Post', 'autonomous-content-bot' ); ?>
										</a></small>
									<?php endif; ?>
								</td>
								<td>
									<?php echo esc_html( date_i18n( get_option( 'date_format' ), strtotime( $item['target_date'] ) ) ); ?>
									<?php if ( $is_overdue ) : ?>
										<br><span style="color: #d63638; font-weight: 600;"><?php esc_html_e( 'Overdue', 'autonomous-content-bot' ); ?></span>
									<?php endif; ?>
								</td>
								<?php if ( $show_trend ) : ?>
									<?php
									$metric = $keyword_metrics[ strtolower( $item['topic'] ) ] ?? null;
									$trend_direction = $metric['trend_direction'] ?? 'stable';
									$volume = isset( $metric['avg_monthly_searches'] ) ? (int) $metric['avg_monthly_searches'] : 0;
									$trend_class = 'acb-perf-change--neutral';
									$trend_icon = '→';
									if ( 'rising' === $trend_direction ) {
										$trend_class = 'acb-perf-change--positive';
										$trend_icon = '↑';
									} elseif ( 'declining' === $trend_direction ) {
										$trend_class = 'acb-perf-change--negative';
										$trend_icon = '↓';
									}
									?>
									<td>
										<?php if ( $metric ) : ?>
											<span class="<?php echo esc_attr( $trend_class ); ?>"><?php echo esc_html( $trend_icon ); ?></span>
											<?php echo esc_html( number_format_i18n( $volume ) ); ?>
										<?php else : ?>
											<span style="color: #50575e;">-</span>
										<?php endif; ?>
									</td>
								<?php endif; ?>
								<td>
									<?php
									$status_labels = array(
										'pending'   => '<span style="color: #996800;">⏳ ' . __( 'Pending', 'autonomous-content-bot' ) . '</span>',
										'generated' => '<span style="color: #00a32a;">✓ ' . __( 'Generated', 'autonomous-content-bot' ) . '</span>',
									);
									echo wp_kses_post( $status_labels[ $item['status'] ] ?? $item['status'] );
									?>
								</td>
								<td><small><?php echo esc_html( wp_trim_words( $item['notes'], 10 ) ); ?></small></td>
								<td>
									<?php if ( $item['status'] === 'pending' ) : ?>
										<form method="post" style="display: inline-block;">
											<?php wp_nonce_field( 'acb_planner_action', 'acb_planner_nonce' ); ?>
											<input type="hidden" name="acb_action" value="generate_now">
											<input type="hidden" name="item_id" value="<?php echo esc_attr( $item['id'] ); ?>">
											<button type="submit" class="button button-small"><?php esc_html_e( 'Generate Now', 'autonomous-content-bot' ); ?></button>
										</form>
										<a href="#TB_inline?width=600&height=400&inlineId=acb-item-modal"
										   class="thickbox button button-small acb-edit-item"
										   data-item='<?php echo esc_attr( wp_json_encode( $item ) ); ?>'>
											<?php esc_html_e( 'Edit', 'autonomous-content-bot' ); ?>
										</a>
									<?php endif; ?>
									<form method="post" style="display: inline-block;" onsubmit="return confirm('<?php esc_attr_e( 'Delete this item?', 'autonomous-content-bot' ); ?>');">
										<?php wp_nonce_field( 'acb_planner_action', 'acb_planner_nonce' ); ?>
										<input type="hidden" name="acb_action" value="delete_item">
										<input type="hidden" name="item_id" value="<?php echo esc_attr( $item['id'] ); ?>">
										<button type="submit" class="button button-small button-link-delete"><?php esc_html_e( 'Delete', 'autonomous-content-bot' ); ?></button>
									</form>
								</td>
							</tr>
						<?php endforeach; ?>
					<?php endif; ?>
				</tbody>
			</table>

			<script>
			jQuery(document).ready(function($) {
				// Auto-close ThickBox after a successful save (page reloaded with notice)
				if ($('.notice-success').length && typeof tb_remove === 'function') {
					try { tb_remove(); } catch(e) {}
				}

				$('#acb-add-item-btn').on('click', function(e) {
					e.preventDefault();
					$('#acb-item-id').val('');
					$('#acb-topic').val('');
					$('#acb-target-date').val('<?php echo esc_js( current_time( 'Y-m-d' ) ); ?>');
					$('#acb-notes').val('');
					$('input[name="acb_action"]').val('add_item');
					tb_show('<?php esc_html_e( 'Add Content Item', 'autonomous-content-bot' ); ?>', '#TB_inline?width=600&height=400&inlineId=acb-item-modal');
				});
				$('.acb-edit-item').on('click', function(e) {
					var item = $(this).data('item');
					$('#acb-item-id').val(item.id);
					$('#acb-topic').val(item.topic);
					$('#acb-target-date').val(item.target_date);
					$('#acb-notes').val(item.notes);
					$('input[name="acb_action"]').val('update_item');
				});

				// Intercept modal form submit — do it via AJAX to close modal smoothly
				$('#acb-item-modal form').on('submit', function(e) {
					e.preventDefault();
					var $form = $(this);
					var $submitBtn = $form.find('button[type="submit"]');
					$submitBtn.prop('disabled', true).text('<?php esc_html_e( 'Saving...', 'autonomous-content-bot' ); ?>');

					$.post(window.location.href, $form.serialize(), function() {
						if (typeof tb_remove === 'function') {
							try { tb_remove(); } catch(ex) {}
						}
						window.location.reload();
					}).fail(function() {
						$submitBtn.prop('disabled', false).text('<?php esc_html_e( 'Save Item', 'autonomous-content-bot' ); ?>');
						alert('<?php esc_html_e( 'Save failed. Please try again.', 'autonomous-content-bot' ); ?>');
					});
				});
			});
			</script>
		</div>
		<?php
	}

	private static function handle_actions() {
		if ( ! isset( $_POST['acb_action'] ) || ! isset( $_POST['acb_planner_nonce'] ) ) {
			return;
		}
		if ( ! wp_verify_nonce( $_POST['acb_planner_nonce'], 'acb_planner_action' ) ) {
			wp_die( esc_html__( 'Security check failed', 'autonomous-content-bot' ) );
		}
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Unauthorized', 'autonomous-content-bot' ) );
		}

		$action = sanitize_text_field( $_POST['acb_action'] );

		switch ( $action ) {
			case 'add_item':
				ACB_Content_Planner::add_item( $_POST );
				self::show_notice( __( 'Content item added successfully.', 'autonomous-content-bot' ), 'success' );
				break;
			case 'update_item':
				ACB_Content_Planner::update_item( sanitize_text_field( $_POST['item_id'] ), $_POST );
				self::show_notice( __( 'Content item updated successfully.', 'autonomous-content-bot' ), 'success' );
				break;
			case 'delete_item':
				ACB_Content_Planner::delete_item( sanitize_text_field( $_POST['item_id'] ) );
				self::show_notice( __( 'Content item deleted.', 'autonomous-content-bot' ), 'success' );
				break;
			case 'generate_now':
				self::handle_generate_now( sanitize_text_field( $_POST['item_id'] ) );
				break;
		}
	}

	private static function handle_generate_now( $item_id ) {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Unauthorized', 'autonomous-content-bot' ) );
		}

		if ( function_exists( 'set_time_limit' ) ) {
			set_time_limit( 300 );
		}

		$item = ACB_Content_Planner::get_item( $item_id );
		if ( ! $item ) {
			self::show_notice( __( 'Item not found.', 'autonomous-content-bot' ), 'error' );
			return;
		}

		$options = get_option( 'acb_settings', array() );
		$source_posts = get_posts( array(
			'post_type'      => 'post',
			'post_status'    => 'publish',
			'posts_per_page' => 1,
			'orderby'        => 'rand',
		));

		if ( empty( $source_posts ) ) {
			self::show_notice( __( 'No published posts found to use as inspiration.', 'autonomous-content-bot' ), 'error' );
			return;
		}

		try {
			require_once ACB_PLUGIN_DIR . 'includes/class-orchestrator.php';
			$orchestrator = new ACB_Orchestrator( $options );

			add_filter( 'acb_override_chosen_topic', function() use ( $item ) {
				return $item['topic'];
			});

			$result = $orchestrator->run_generation_cycle( $source_posts[0] );

			if ( $result['success'] ) {
				ACB_Content_Planner::mark_generated( $item_id, $result['post_id'] );
				self::show_notice(
					sprintf(
						__( 'Content generated successfully! <a href="%s">View post</a> | <a href="%s">Optimize with AEO →</a>', 'autonomous-content-bot' ),
						esc_url( get_edit_post_link( $result['post_id'] ) ),
						esc_url( admin_url( 'admin.php?page=acb-optimizer' ) )
					),
					'success'
				);
			} else {
				acb_log( 'error', 'Planner Generate Now failed: ' . ( $result['message'] ?? 'unknown error' ) );
				self::show_notice( __( 'Generation failed. Check the plugin logs for details.', 'autonomous-content-bot' ), 'error' );
			}
		} catch ( Exception $e ) {
			acb_log( 'error', 'Planner Generate Now exception: ' . $e->getMessage() );
			self::show_notice( __( 'Generation failed. Check the plugin logs for details.', 'autonomous-content-bot' ), 'error' );
		}
	}

	private static function show_notice( $message, $type = 'info' ) {
		add_settings_error( 'acb_planner_messages', 'acb_planner_message', $message, $type );
		settings_errors( 'acb_planner_messages' );
	}
}
