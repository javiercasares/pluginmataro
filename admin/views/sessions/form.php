<?php
/**
 * Session add/edit form view.
 *
 * Available variables:
 *   $item          object|null    Existing session, or null when adding.
 *   $catches       array          Existing catch rows (when editing).
 *   $gear_ids      array          IDs of gear already assigned to the session.
 *   $locations     array          All locations for the select.
 *   $fishing_types array          All fishing types for the select.
 *   $species_list  array          All species for the catches repeater.
 *   $user_gear     array          Gear belonging to the session owner.
 *   $error         string         Error key, if any.
 *   $form_url      string
 *   $list_url      string
 *
 * @package Fishing_Log
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$page_title = $item
	? __( 'Edit Session', 'pluginmataro' )
	: __( 'Add Session', 'pluginmataro' );

$catch_count = count( $catches );
?>
<div class="wrap">
	<h1><?php echo esc_html( $page_title ); ?></h1>

	<?php Fishing_Log_Sessions_Controller::render_notices(); ?>

	<form method="post" action="<?php echo esc_url( $form_url ); ?>">
		<?php wp_nonce_field( 'fishing_log_save_session', 'fishing_log_session_nonce' ); ?>
		<input type="hidden" name="action" value="save_session" />
		<?php if ( $item ) : ?>
			<input type="hidden" name="id" value="<?php echo absint( $item->id ); ?>" />
		<?php endif; ?>

		<table class="form-table fishing-log-form-table" role="presentation">
			<tr>
				<th scope="row">
					<label for="session-date">
						<?php esc_html_e( 'Date', 'pluginmataro' ); ?>
						<span class="fishing-log-required" aria-hidden="true">*</span>
					</label>
				</th>
				<td>
					<input
						type="date"
						id="session-date"
						name="session_date"
						value="<?php echo $item ? esc_attr( $item->session_date ) : esc_attr( wp_date( 'Y-m-d' ) ); ?>"
						required
					/>
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="session-location"><?php esc_html_e( 'Location', 'pluginmataro' ); ?></label>
				</th>
				<td>
					<select id="session-location" name="location_id">
						<option value="0"><?php esc_html_e( '— None —', 'pluginmataro' ); ?></option>
						<?php foreach ( $locations as $loc ) : ?>
							<option
								value="<?php echo absint( $loc->id ); ?>"
								<?php selected( $item && (int) $item->location_id === (int) $loc->id ); ?>
							>
								<?php echo esc_html( $loc->name ); ?>
							</option>
						<?php endforeach; ?>
					</select>
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="session-fishing-type"><?php esc_html_e( 'Fishing Type', 'pluginmataro' ); ?></label>
				</th>
				<td>
					<select id="session-fishing-type" name="fishing_type_id">
						<option value="0"><?php esc_html_e( '— None —', 'pluginmataro' ); ?></option>
						<?php foreach ( $fishing_types as $ft ) : ?>
							<option
								value="<?php echo absint( $ft->id ); ?>"
								<?php selected( $item && (int) $item->fishing_type_id === (int) $ft->id ); ?>
							>
								<?php echo esc_html( $ft->name ); ?>
							</option>
						<?php endforeach; ?>
					</select>
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="session-weather"><?php esc_html_e( 'Weather', 'pluginmataro' ); ?></label>
				</th>
				<td>
					<input
						type="text"
						id="session-weather"
						name="weather"
						value="<?php echo $item ? esc_attr( $item->weather ) : ''; ?>"
						class="regular-text"
						maxlength="100"
					/>
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="session-tide"><?php esc_html_e( 'Tide', 'pluginmataro' ); ?></label>
				</th>
				<td>
					<input
						type="text"
						id="session-tide"
						name="tide"
						value="<?php echo $item ? esc_attr( $item->tide ) : ''; ?>"
						class="regular-text"
						maxlength="100"
					/>
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="session-moon"><?php esc_html_e( 'Moon', 'pluginmataro' ); ?></label>
				</th>
				<td>
					<input
						type="text"
						id="session-moon"
						name="moon"
						value="<?php echo $item ? esc_attr( $item->moon ) : ''; ?>"
						class="regular-text"
						maxlength="100"
					/>
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="session-notes"><?php esc_html_e( 'Notes', 'pluginmataro' ); ?></label>
				</th>
				<td>
					<textarea
						id="session-notes"
						name="notes"
						rows="4"
						class="large-text"
					><?php echo $item ? esc_textarea( $item->notes ) : ''; ?></textarea>
				</td>
			</tr>
		</table>

		<!-- ===== Catches repeater ===== -->
		<h2><?php esc_html_e( 'Catches', 'pluginmataro' ); ?></h2>

		<div id="fishing-log-catches">
			<table>
				<thead>
					<tr>
						<th><?php esc_html_e( 'Species', 'pluginmataro' ); ?></th>
						<th><?php esc_html_e( 'Quantity', 'pluginmataro' ); ?></th>
						<th><?php esc_html_e( 'Weight (kg)', 'pluginmataro' ); ?></th>
						<th><?php esc_html_e( 'Notes', 'pluginmataro' ); ?></th>
						<th></th>
					</tr>
				</thead>
				<tbody id="fishing-log-catches-body">
					<?php foreach ( $catches as $i => $catch ) : ?>
						<tr class="fishing-log-catch-row">
							<td>
								<select name="catches[<?php echo absint( $i ); ?>][species_id]">
									<?php foreach ( $species_list as $sp ) : ?>
										<option
											value="<?php echo absint( $sp->id ); ?>"
											<?php selected( (int) $catch->species_id, (int) $sp->id ); ?>
										>
											<?php echo esc_html( $sp->name ); ?>
										</option>
									<?php endforeach; ?>
								</select>
							</td>
							<td>
								<input
									type="number"
									name="catches[<?php echo absint( $i ); ?>][quantity]"
									value="<?php echo absint( $catch->quantity ); ?>"
									min="1"
									style="width:70px"
								/>
							</td>
							<td>
								<input
									type="number"
									name="catches[<?php echo absint( $i ); ?>][weight_kg]"
									value="<?php echo null !== $catch->weight_kg ? esc_attr( $catch->weight_kg ) : ''; ?>"
									min="0"
									step="0.001"
									placeholder="0.000"
									style="width:90px"
								/>
							</td>
							<td>
								<input
									type="text"
									name="catches[<?php echo absint( $i ); ?>][notes]"
									value="<?php echo esc_attr( $catch->notes ); ?>"
									maxlength="255"
									class="regular-text"
								/>
							</td>
							<td>
								<button type="button" class="button fishing-log-remove-catch">
									<?php esc_html_e( 'Remove', 'pluginmataro' ); ?>
								</button>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>

			<?php if ( $species_list ) : ?>
				<button type="button" id="fishing-log-add-catch" class="button">
					<?php esc_html_e( '+ Add Species', 'pluginmataro' ); ?>
				</button>
			<?php else : ?>
				<p class="description">
					<?php esc_html_e( 'Add species to the catalogue before recording catches.', 'pluginmataro' ); ?>
				</p>
			<?php endif; ?>
		</div>

		<!-- Catch template (hidden, used by JS) -->
		<?php if ( $species_list ) : ?>
		<template id="fishing-log-catch-template">
			<tr class="fishing-log-catch-row">
				<td>
					<select name="catches[__INDEX__][species_id]">
						<?php foreach ( $species_list as $sp ) : ?>
							<option value="<?php echo absint( $sp->id ); ?>"><?php echo esc_html( $sp->name ); ?></option>
						<?php endforeach; ?>
					</select>
				</td>
				<td>
					<input type="number" name="catches[__INDEX__][quantity]" value="1" min="1" style="width:70px" />
				</td>
				<td>
					<input type="number" name="catches[__INDEX__][weight_kg]" value="" min="0" step="0.001" placeholder="0.000" style="width:90px" />
				</td>
				<td>
					<input type="text" name="catches[__INDEX__][notes]" value="" maxlength="255" class="regular-text" />
				</td>
				<td>
					<button type="button" class="button fishing-log-remove-catch">
						<?php esc_html_e( 'Remove', 'pluginmataro' ); ?>
					</button>
				</td>
			</tr>
		</template>
		<?php endif; ?>

		<!-- JS initialisation -->
		<script>
		window.fishingLogAdmin = { catchCount: <?php echo absint( $catch_count ); ?> };
		</script>

		<!-- ===== Gear checkboxes ===== -->
		<?php if ( $user_gear ) : ?>
			<h2><?php esc_html_e( 'Gear Used', 'pluginmataro' ); ?></h2>
			<div id="fishing-log-gear-list">
				<?php foreach ( $user_gear as $gear ) : ?>
					<label>
						<input
							type="checkbox"
							name="gear_ids[]"
							value="<?php echo absint( $gear->id ); ?>"
							<?php checked( in_array( (int) $gear->id, array_map( 'intval', $gear_ids ), true ) ); ?>
						/>
						<?php
						$gear_label = esc_html( $gear->name );
						if ( $gear->brand || $gear->model ) {
							$parts       = array_filter( array( $gear->brand, $gear->model ) );
							$gear_label .= ' <span style="color:#888">(' . esc_html( implode( ' ', $parts ) ) . ')</span>';
						}
						echo $gear_label; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped per part above.
						?>
					</label>
				<?php endforeach; ?>
			</div>
		<?php else : ?>
			<p class="description"><?php esc_html_e( 'No gear items found. Add gear via My Gear before linking it to sessions.', 'pluginmataro' ); ?></p>
		<?php endif; ?>

		<br />
		<?php
		submit_button(
			$item
				? __( 'Update Session', 'pluginmataro' )
				: __( 'Add Session', 'pluginmataro' )
		);
		?>
		<a href="<?php echo esc_url( $list_url ); ?>"><?php esc_html_e( 'Cancel', 'pluginmataro' ); ?></a>
	</form>
</div>
