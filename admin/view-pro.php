<?php
/**
 * "PRO Features" tab. Information only: no free feature is locked or limited.
 *
 * @package WindCodex_AI_Agent_Control
 */

defined( 'ABSPATH' ) || exit;

$wcac_pro_url = 'https://windcodex.com/product/ai-agent-control-pro/?utm_source=plugin&utm_medium=pro-tab&utm_campaign=agent-control';

// Situation, what happens with Free, what Pro does.
$wcac_pro_cases = array(
	array( __( 'You use more than one AI app', 'windcodex-ai-agent-control' ), __( 'All apps share one set of permissions', 'windcodex-ai-agent-control' ), __( 'Each app gets its own agent and limits', 'windcodex-ai-agent-control' ) ),
	array( __( 'An AI app changes something you did not want', 'windcodex-ai-agent-control' ), __( 'Put it back by hand', 'windcodex-ai-agent-control' ), __( 'Undo it with one click', 'windcodex-ai-agent-control' ) ),
	array( __( 'A risky change should wait for you', 'windcodex-ai-agent-control' ), __( 'A granted tool runs straight away', 'windcodex-ai-agent-control' ), __( 'It waits until you approve it', 'windcodex-ai-agent-control' ) ),
	array( __( 'A wrong price could reach your store', 'windcodex-ai-agent-control' ), __( 'The tool is allowed or not', 'windcodex-ai-agent-control' ), __( 'Set how far a price may move', 'windcodex-ai-agent-control' ) ),
	array( __( 'Hundreds of posts need SEO titles', 'windcodex-ai-agent-control' ), __( 'No SEO tools built in', 'windcodex-ai-agent-control' ), __( 'An SEO Agent audits and writes them', 'windcodex-ai-agent-control' ) ),
	array( __( 'Old links break after a change', 'windcodex-ai-agent-control' ), __( 'Find and fix them yourself', 'windcodex-ai-agent-control' ), __( 'Redirects, with a log of pages not found', 'windcodex-ai-agent-control' ) ),
	array( __( 'Something odd happens overnight', 'windcodex-ai-agent-control' ), __( 'You find out when you look', 'windcodex-ai-agent-control' ), __( 'An alert reaches your email, Slack or Discord', 'windcodex-ai-agent-control' ) ),
);

// Group => feature => whether Free has it too. Pro has all of them.
$wcac_pro_compare = array(
	__( 'Control', 'windcodex-ai-agent-control' )  => array(
		__( 'Per-tool permissions, destructive lock and kill switch', 'windcodex-ai-agent-control' ) => true,
		__( 'Access expiry, access tokens and hidden customer details', 'windcodex-ai-agent-control' ) => true,
		__( 'Several agents, one for each AI app, with 8 profiles', 'windcodex-ai-agent-control' ) => false,
		__( 'Approvals for risky actions', 'windcodex-ai-agent-control' ) => false,
		__( 'Working hours, allowed IP addresses and daily call limit', 'windcodex-ai-agent-control' ) => false,
		__( 'WooCommerce store limits', 'windcodex-ai-agent-control' ) => false,
	),
	__( 'Tools', 'windcodex-ai-agent-control' )    => array(
		__( '40 built-in tools and site knowledge', 'windcodex-ai-agent-control' ) => true,
		__( '60 more tools: SEO, images, blocks, widgets, bulk edits, redirects', 'windcodex-ai-agent-control' ) => false,
		__( 'One-click undo and agent memory', 'windcodex-ai-agent-control' ) => false,
	),
	__( 'Activity', 'windcodex-ai-agent-control' ) => array(
		__( 'Activity log for 7 days', 'windcodex-ai-agent-control' ) => true,
		__( '90 days with CSV export and more charts', 'windcodex-ai-agent-control' ) => false,
		__( 'Instant alerts and weekly digest', 'windcodex-ai-agent-control' ) => false,
		__( 'Export and import settings between sites', 'windcodex-ai-agent-control' ) => false,
	),
);

// Feature boxes: icon, title, text, sample lines (label, tag, tag colour).
$wcac_pro_features_list = array(
	array( 'users-group', __( 'An agent for each AI app', 'windcodex-ai-agent-control' ), __( 'Every app gets its own sign-in and permissions. Start from 8 ready-made profiles.', 'windcodex-ai-agent-control' ), array(
		array( __( 'Claude, Content Agent', 'windcodex-ai-agent-control' ), __( 'Posts and media', 'windcodex-ai-agent-control' ), 'good' ),
		array( __( 'ChatGPT, SEO Agent', 'windcodex-ai-agent-control' ), __( 'SEO tools', 'windcodex-ai-agent-control' ), '' ),
		array( __( 'Cursor, Developer Agent', 'windcodex-ai-agent-control' ), __( 'Read only', 'windcodex-ai-agent-control' ), '' ),
	) ),
	array( 'shield-check', __( 'Approvals for risky actions', 'windcodex-ai-agent-control' ), __( 'Choose what an agent must ask about. The call waits until you approve or reject it in WordPress.', 'windcodex-ai-agent-control' ), array(
		array( __( 'Move 3 posts to the trash', 'windcodex-ai-agent-control' ), __( 'Waiting', 'windcodex-ai-agent-control' ), 'bad' ),
		array( __( 'Update a product price', 'windcodex-ai-agent-control' ), __( 'Approved', 'windcodex-ai-agent-control' ), 'good' ),
		array( __( 'Reply to a comment', 'windcodex-ai-agent-control' ), __( 'Rejected', 'windcodex-ai-agent-control' ), '' ),
	) ),
	array( 'shopping-cart', __( 'WooCommerce store limits', 'windcodex-ai-agent-control' ), __( 'Stop a costly mistake before it reaches your store. Over a limit, the call is held or refused.', 'windcodex-ai-agent-control' ), array(
		array( __( 'Price change up to 50%', 'windcodex-ai-agent-control' ), __( 'On', 'windcodex-ai-agent-control' ), 'good' ),
		array( __( 'Refunds up to 500 a day', 'windcodex-ai-agent-control' ), __( 'On', 'windcodex-ai-agent-control' ), 'good' ),
		array( __( 'Price change of 80%', 'windcodex-ai-agent-control' ), __( 'Stopped', 'windcodex-ai-agent-control' ), 'bad' ),
	) ),
	array( 'history', __( 'One-click undo', 'windcodex-ai-agent-control' ), __( 'Changes made with the built-in tools are kept for 30 days and can be put back.', 'windcodex-ai-agent-control' ), array(
		array( __( 'SEO title of "Summer sale"', 'windcodex-ai-agent-control' ), __( 'Undo', 'windcodex-ai-agent-control' ), '' ),
		array( __( 'Alt text on 12 images', 'windcodex-ai-agent-control' ), __( 'Undo', 'windcodex-ai-agent-control' ), '' ),
		array( __( 'Redirect /old-shop', 'windcodex-ai-agent-control' ), __( 'Undo', 'windcodex-ai-agent-control' ), '' ),
	) ),
	array( 'calendar-time', __( 'When and where agents work', 'windcodex-ai-agent-control' ), __( 'Give temporary access, set working hours, limit IP addresses and cap the calls per day.', 'windcodex-ai-agent-control' ), array(
		array( __( 'Monday to Friday, 9 to 18', 'windcodex-ai-agent-control' ), __( 'Hours', 'windcodex-ai-agent-control' ), '' ),
		array( __( 'Your office IP address only', 'windcodex-ai-agent-control' ), __( 'Address', 'windcodex-ai-agent-control' ), '' ),
		array( __( '1,000 calls a day', 'windcodex-ai-agent-control' ), __( 'Limit', 'windcodex-ai-agent-control' ), '' ),
	) ),
	array( 'bell', __( 'Alerts and weekly digest', 'windcodex-ai-agent-control' ), __( 'Hear about refused calls, unusual changes and waiting approvals by email, Slack or Discord.', 'windcodex-ai-agent-control' ), array(
		array( __( '10 calls refused in 10 minutes', 'windcodex-ai-agent-control' ), __( 'Alert', 'windcodex-ai-agent-control' ), 'bad' ),
		array( __( 'A call is waiting for approval', 'windcodex-ai-agent-control' ), __( 'Notice', 'windcodex-ai-agent-control' ), '' ),
		array( __( 'Monday summary', 'windcodex-ai-agent-control' ), __( 'Digest', 'windcodex-ai-agent-control' ), 'good' ),
	) ),
	array( 'book', __( 'Agent memory', 'windcodex-ai-agent-control' ), __( 'Agents remember your tone and your rules between conversations. You can read and delete every note.', 'windcodex-ai-agent-control' ), array(
		array( __( 'Write in British English', 'windcodex-ai-agent-control' ), __( 'Saved', 'windcodex-ai-agent-control' ), 'good' ),
		array( __( 'Never discount gift cards', 'windcodex-ai-agent-control' ), __( 'Saved', 'windcodex-ai-agent-control' ), 'good' ),
		array( __( 'Sign replies as the team', 'windcodex-ai-agent-control' ), __( 'Saved', 'windcodex-ai-agent-control' ), 'good' ),
	) ),
	array( 'clipboard', __( 'A full record', 'windcodex-ai-agent-control' ), __( 'Every call for 90 days with filters, charts, CSV export, and settings you can copy to other sites.', 'windcodex-ai-agent-control' ), array(
		array( __( 'Calls in the last 90 days', 'windcodex-ai-agent-control' ), __( 'Charts', 'windcodex-ai-agent-control' ), '' ),
		array( __( 'Activity as a spreadsheet', 'windcodex-ai-agent-control' ), __( 'CSV', 'windcodex-ai-agent-control' ), '' ),
		array( __( 'Agents and limits to another site', 'windcodex-ai-agent-control' ), __( 'Export', 'windcodex-ai-agent-control' ), '' ),
	) ),
);

// The tools Pro adds: icon, group, number of tools, what they do.
$wcac_pro_tools = array(
	array( 'search', __( 'SEO', 'windcodex-ai-agent-control' ), 9, __( 'Titles, descriptions, audits, internal links and noindex, for Yoast, Rank Math, SEOPress and All in One SEO.', 'windcodex-ai-agent-control' ) ),
	array( 'photo', __( 'Images', 'windcodex-ai-agent-control' ), 9, __( 'Compress, make WebP copies, fix alt text and find unused media.', 'windcodex-ai-agent-control' ) ),
	array( 'file-text', __( 'Page blocks', 'windcodex-ai-agent-control' ), 7, __( 'Add, change and move blocks without rewriting the whole page.', 'windcodex-ai-agent-control' ) ),
	array( 'category', __( 'Widgets', 'windcodex-ai-agent-control' ), 4, __( 'List, add, change and remove widgets.', 'windcodex-ai-agent-control' ) ),
	array( 'pencil', __( 'Bulk edits', 'windcodex-ai-agent-control' ), 4, __( 'Status, categories and find and replace across many posts.', 'windcodex-ai-agent-control' ) ),
	array( 'arrows-right-left', __( 'Redirects', 'windcodex-ai-agent-control' ), 6, __( 'Create redirects, test an address and see pages not found.', 'windcodex-ai-agent-control' ) ),
	array( 'dashboard', __( 'Site health', 'windcodex-ai-agent-control' ), 9, __( 'Plugins, scheduled tasks, database, error log, HTTPS and page speed.', 'windcodex-ai-agent-control' ) ),
	array( 'code', __( 'Developer', 'windcodex-ai-agent-control' ), 7, __( 'Read hooks, files and database tables. Read only.', 'windcodex-ai-agent-control' ) ),
	array( 'rotate', __( 'Undo and memory', 'windcodex-ai-agent-control' ), 5, __( 'List and undo changes, and save notes for later.', 'windcodex-ai-agent-control' ) ),
);

$wcac_pro_faq = array(
	__( 'Do I lose my current setup?', 'windcodex-ai-agent-control' )      => __( 'No. Install and activate PRO while the free plugin is still there. It turns the free plugin off, and your permissions and connected apps carry over.', 'windcodex-ai-agent-control' ),
	__( 'Does the free plugin keep working?', 'windcodex-ai-agent-control' ) => __( 'Yes. Nothing in the free plugin is limited or time-bound.', 'windcodex-ai-agent-control' ),
	__( 'Which AI apps work with it?', 'windcodex-ai-agent-control' )      => __( 'The same as the free plugin: Claude, ChatGPT, Cursor and other apps that support MCP.', 'windcodex-ai-agent-control' ),
	__( 'Do I need WooCommerce?', 'windcodex-ai-agent-control' )           => __( 'No. WooCommerce adds its order and product tools, the store profiles and the store limits.', 'windcodex-ai-agent-control' ),
	__( 'Does the AI app get my admin password?', 'windcodex-ai-agent-control' ) => __( 'No. The app signs in through OAuth and gets its own limited access. It never sees your password.', 'windcodex-ai-agent-control' ),
	__( 'Can every change be undone?', 'windcodex-ai-agent-control' ) => __( 'Changes made with the built-in tools can be undone for 30 days. Changes made by tools from other plugins cannot.', 'windcodex-ai-agent-control' ),
	__( 'What are the requirements?', 'windcodex-ai-agent-control' ) => __( 'WordPress 6.9 or later, PHP 7.4 or later, pretty permalinks, and HTTPS on a public domain so AI apps can reach your site.', 'windcodex-ai-agent-control' ),
);

$wcac_pro_yes = '<span class="dashicons dashicons-yes-alt wcac-pro-yes" aria-hidden="true"></span><span class="screen-reader-text">' . esc_html__( 'Yes', 'windcodex-ai-agent-control' ) . '</span>';
$wcac_pro_no  = '<span aria-hidden="true">&ndash;</span><span class="screen-reader-text">' . esc_html__( 'No', 'windcodex-ai-agent-control' ) . '</span>';

$wcac_pro_trust = static function () {
	?>
	<ul class="wcac-pro-trust">
		<li><?php WCAC_Icons::render( 'shield-check' ); ?><?php esc_html_e( '14-day money-back guarantee', 'windcodex-ai-agent-control' ); ?></li>
		<li><?php WCAC_Icons::render( 'mail' ); ?><?php esc_html_e( 'Priority support', 'windcodex-ai-agent-control' ); ?></li>
	</ul>
	<?php
};
?>
<div class="wcac-pro">

	<div class="wcac-pro-card wcac-pro-hero">
		<div class="wcac-pro-hero-text">
			<span class="wcac-pro-eyebrow"><?php esc_html_e( 'AI Agent Control PRO', 'windcodex-ai-agent-control' ); ?></span>
			<h3><?php esc_html_e( 'One agent for every job', 'windcodex-ai-agent-control' ); ?></h3>
			<p class="wcac-pro-muted wcac-pro-lead"><?php esc_html_e( 'Give each AI app its own agent, hold risky actions for your approval, and undo changes with one click.', 'windcodex-ai-agent-control' ); ?></p>
			<p class="wcac-pro-actions">
				<a class="wcac-pro-btn" href="<?php echo esc_url( $wcac_pro_url ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Get AI Agent Control PRO', 'windcodex-ai-agent-control' ); ?></a>
				<a class="wcac-pro-btn-light" href="#wcac-pro-compare"><?php esc_html_e( 'See what\'s included', 'windcodex-ai-agent-control' ); ?></a>
			</p>
			<?php $wcac_pro_trust(); ?>
		</div>
		<div class="wcac-pro-hero-art" aria-hidden="true">
			<span class="wcac-pro-stripe wcac-pro-stripe-1"></span>
			<span class="wcac-pro-stripe wcac-pro-stripe-2"></span>
			<div class="wcac-pro-window">
				<div class="wcac-pro-window-bar"><i></i><i></i><i></i><strong><?php esc_html_e( 'Agents', 'windcodex-ai-agent-control' ); ?></strong><span><?php esc_html_e( 'Sample', 'windcodex-ai-agent-control' ); ?></span></div>
				<div class="wcac-pro-rule"><span class="wcac-pro-sq"><?php WCAC_Icons::render( 'pencil' ); ?></span><span class="wcac-pro-rule-text"><strong><?php esc_html_e( 'Content Agent', 'windcodex-ai-agent-control' ); ?></strong><span><?php esc_html_e( 'Posts and media, no deletes', 'windcodex-ai-agent-control' ); ?></span></span><span class="wcac-pro-tag wcac-pro-good"><?php esc_html_e( 'Connected', 'windcodex-ai-agent-control' ); ?></span></div>
				<div class="wcac-pro-rule"><span class="wcac-pro-sq"><?php WCAC_Icons::render( 'tag' ); ?></span><span class="wcac-pro-rule-text"><strong><?php esc_html_e( 'Price change +40%', 'windcodex-ai-agent-control' ); ?></strong><span><?php esc_html_e( 'Over the store limit', 'windcodex-ai-agent-control' ); ?></span></span><span class="wcac-pro-tag"><?php esc_html_e( 'Held', 'windcodex-ai-agent-control' ); ?></span></div>
				<div class="wcac-pro-rule"><span class="wcac-pro-sq"><?php WCAC_Icons::render( 'history' ); ?></span><span class="wcac-pro-rule-text"><strong><?php esc_html_e( 'SEO title changed', 'windcodex-ai-agent-control' ); ?></strong><span><?php esc_html_e( 'SEO Agent, 2 minutes ago', 'windcodex-ai-agent-control' ); ?></span></span><span class="wcac-pro-tag"><?php esc_html_e( 'Undo', 'windcodex-ai-agent-control' ); ?></span></div>
				<div class="wcac-pro-chart">
					<span><?php esc_html_e( 'Calls this week', 'windcodex-ai-agent-control' ); ?></span>
					<div><b></b><b></b><b></b><b></b><b></b><b></b><b></b></div>
				</div>
			</div>
		</div>
	</div>

	<div class="wcac-pro-nums">
		<div class="wcac-pro-card wcac-pro-num"><strong><?php echo esc_html( number_format_i18n( 100 ) ); ?></strong><span><?php esc_html_e( 'built-in tools', 'windcodex-ai-agent-control' ); ?></span></div>
		<div class="wcac-pro-card wcac-pro-num"><strong><?php echo esc_html( number_format_i18n( 8 ) ); ?></strong><span><?php esc_html_e( 'ready-made profiles', 'windcodex-ai-agent-control' ); ?></span></div>
		<div class="wcac-pro-card wcac-pro-num"><strong><?php echo esc_html( number_format_i18n( 30 ) ); ?></strong><span><?php esc_html_e( 'days to undo a change', 'windcodex-ai-agent-control' ); ?></span></div>
		<div class="wcac-pro-card wcac-pro-num"><strong><?php echo esc_html( number_format_i18n( 90 ) ); ?></strong><span><?php esc_html_e( 'days of activity log', 'windcodex-ai-agent-control' ); ?></span></div>
	</div>

	<div class="wcac-pro-grid wcac-pro-grid-3">
		<div class="wcac-pro-card wcac-pro-point"><span class="wcac-pro-ico"><?php WCAC_Icons::render( 'users-group' ); ?></span><div><strong><?php esc_html_e( 'Separate agents', 'windcodex-ai-agent-control' ); ?></strong><span><?php esc_html_e( 'Cut one off and nothing else changes', 'windcodex-ai-agent-control' ); ?></span></div></div>
		<div class="wcac-pro-card wcac-pro-point"><span class="wcac-pro-ico"><?php WCAC_Icons::render( 'history' ); ?></span><div><strong><?php esc_html_e( 'Mistakes stay small', 'windcodex-ai-agent-control' ); ?></strong><span><?php esc_html_e( 'Approvals, store limits and undo', 'windcodex-ai-agent-control' ); ?></span></div></div>
		<div class="wcac-pro-card wcac-pro-point"><span class="wcac-pro-ico"><?php WCAC_Icons::render( 'bell' ); ?></span><div><strong><?php esc_html_e( 'Know what happens', 'windcodex-ai-agent-control' ); ?></strong><span><?php esc_html_e( 'Alerts, weekly digest and a longer log', 'windcodex-ai-agent-control' ); ?></span></div></div>
	</div>

	<div class="wcac-pro-title">
		<span class="wcac-pro-eyebrow"><?php esc_html_e( 'Before and after', 'windcodex-ai-agent-control' ); ?></span>
		<h3><?php esc_html_e( 'Let AI do more, with less risk', 'windcodex-ai-agent-control' ); ?></h3>
	</div>
	<div class="wcac-pro-card wcac-pro-cases">
		<table>
			<thead>
				<tr>
					<th scope="col"><?php esc_html_e( 'Your situation', 'windcodex-ai-agent-control' ); ?></th>
					<th scope="col"><?php esc_html_e( 'With Free', 'windcodex-ai-agent-control' ); ?></th>
					<th scope="col"><?php esc_html_e( 'With PRO', 'windcodex-ai-agent-control' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $wcac_pro_cases as $wcac_pro_case ) : ?>
					<tr>
						<th scope="row"><?php echo esc_html( $wcac_pro_case[0] ); ?></th>
						<td data-label="<?php esc_attr_e( 'With Free', 'windcodex-ai-agent-control' ); ?>"><?php echo esc_html( $wcac_pro_case[1] ); ?></td>
						<td data-label="<?php esc_attr_e( 'With PRO', 'windcodex-ai-agent-control' ); ?>"><?php echo esc_html( $wcac_pro_case[2] ); ?></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	</div>

	<div class="wcac-pro-title">
		<span class="wcac-pro-eyebrow"><?php esc_html_e( 'What you unlock', 'windcodex-ai-agent-control' ); ?></span>
		<h3><?php esc_html_e( 'Everything you need to trust AI with your site', 'windcodex-ai-agent-control' ); ?></h3>
	</div>
	<div class="wcac-pro-grid">
		<?php foreach ( $wcac_pro_features_list as $wcac_pro_box ) : ?>
			<div class="wcac-pro-card wcac-pro-box">
				<div class="wcac-pro-head"><span class="wcac-pro-sq"><?php WCAC_Icons::render( $wcac_pro_box[0] ); ?></span><?php echo esc_html( $wcac_pro_box[1] ); ?></div>
				<p class="wcac-pro-muted"><?php echo esc_html( $wcac_pro_box[2] ); ?></p>
				<?php foreach ( $wcac_pro_box[3] as $wcac_pro_line ) : ?>
					<div class="wcac-pro-line"><span><?php echo esc_html( $wcac_pro_line[0] ); ?></span><span class="wcac-pro-tag<?php echo $wcac_pro_line[2] ? ' wcac-pro-' . esc_attr( $wcac_pro_line[2] ) : ''; ?>"><?php echo esc_html( $wcac_pro_line[1] ); ?></span></div>
				<?php endforeach; ?>
			</div>
		<?php endforeach; ?>
	</div>

	<div class="wcac-pro-title">
		<span class="wcac-pro-eyebrow"><?php esc_html_e( '60 more tools', 'windcodex-ai-agent-control' ); ?></span>
		<h3><?php esc_html_e( 'Your AI app can do much more of the work', 'windcodex-ai-agent-control' ); ?></h3>
	</div>
	<div class="wcac-pro-grid wcac-pro-grid-3">
		<?php foreach ( $wcac_pro_tools as $wcac_pro_tool ) : ?>
			<div class="wcac-pro-card wcac-pro-tool">
				<div class="wcac-pro-head"><span class="wcac-pro-ico"><?php WCAC_Icons::render( $wcac_pro_tool[0] ); ?></span><?php echo esc_html( $wcac_pro_tool[1] ); ?><span class="wcac-pro-tag"><?php echo esc_html( number_format_i18n( $wcac_pro_tool[2] ) ); ?></span></div>
				<p class="wcac-pro-muted"><?php echo esc_html( $wcac_pro_tool[3] ); ?></p>
			</div>
		<?php endforeach; ?>
	</div>

	<div class="wcac-pro-title">
		<span class="wcac-pro-eyebrow"><?php esc_html_e( 'Easy upgrade', 'windcodex-ai-agent-control' ); ?></span>
		<h3><?php esc_html_e( 'Keep your setup, switch in three steps', 'windcodex-ai-agent-control' ); ?></h3>
	</div>
	<div class="wcac-pro-grid wcac-pro-grid-3">
		<div class="wcac-pro-card wcac-pro-step"><b><?php echo esc_html( number_format_i18n( 1 ) ); ?></b><strong><?php esc_html_e( 'Get PRO', 'windcodex-ai-agent-control' ); ?></strong><span><?php esc_html_e( 'Buy a license on windcodex.com and download the plugin.', 'windcodex-ai-agent-control' ); ?></span></div>
		<div class="wcac-pro-card wcac-pro-step"><b><?php echo esc_html( number_format_i18n( 2 ) ); ?></b><strong><?php esc_html_e( 'Install and activate', 'windcodex-ai-agent-control' ); ?></strong><span><?php esc_html_e( 'It turns the free plugin off and keeps your permissions and connected apps.', 'windcodex-ai-agent-control' ); ?></span></div>
		<div class="wcac-pro-card wcac-pro-step"><b><?php echo esc_html( number_format_i18n( 3 ) ); ?></b><strong><?php esc_html_e( 'Add your license key', 'windcodex-ai-agent-control' ); ?></strong><span><?php esc_html_e( 'Enter it on the License tab to get updates.', 'windcodex-ai-agent-control' ); ?></span></div>
	</div>
	<p class="wcac-pro-mid"><a class="wcac-pro-btn" href="<?php echo esc_url( $wcac_pro_url ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Get AI Agent Control PRO', 'windcodex-ai-agent-control' ); ?></a></p>

	<div class="wcac-pro-title" id="wcac-pro-compare">
		<span class="wcac-pro-eyebrow"><?php esc_html_e( 'Compare', 'windcodex-ai-agent-control' ); ?></span>
		<h3><?php esc_html_e( 'Free vs PRO, side by side', 'windcodex-ai-agent-control' ); ?></h3>
	</div>
	<div class="wcac-pro-card wcac-pro-compare">
		<table>
			<thead>
				<tr>
					<th scope="col"><?php esc_html_e( 'Feature', 'windcodex-ai-agent-control' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Free', 'windcodex-ai-agent-control' ); ?><span class="wcac-pro-plan"><?php esc_html_e( 'Your plan', 'windcodex-ai-agent-control' ); ?></span></th>
					<th scope="col"><?php esc_html_e( 'PRO', 'windcodex-ai-agent-control' ); ?><span class="wcac-pro-plan"><?php esc_html_e( 'Recommended', 'windcodex-ai-agent-control' ); ?></span></th>
				</tr>
			</thead>
			<?php foreach ( $wcac_pro_compare as $wcac_pro_group => $wcac_pro_features ) : ?>
				<tbody>
					<tr class="wcac-pro-group">
						<th scope="rowgroup" colspan="2"><?php echo esc_html( $wcac_pro_group ); ?></th>
						<td></td>
					</tr>
					<?php foreach ( $wcac_pro_features as $wcac_pro_feature => $wcac_pro_in_free ) : ?>
						<tr>
							<th scope="row"><?php echo esc_html( $wcac_pro_feature ); ?></th>
							<td><?php echo $wcac_pro_in_free ? $wcac_pro_yes : $wcac_pro_no; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built above from escaped parts. ?></td>
							<td><?php echo $wcac_pro_yes; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built above from escaped parts. ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			<?php endforeach; ?>
		</table>
	</div>

	<div class="wcac-pro-title">
		<h3><?php esc_html_e( 'Questions before you buy', 'windcodex-ai-agent-control' ); ?></h3>
	</div>
	<div class="wcac-pro-card wcac-pro-faq">
		<?php $wcac_pro_first = true; ?>
		<?php foreach ( $wcac_pro_faq as $wcac_pro_question => $wcac_pro_answer ) : ?>
			<details<?php echo $wcac_pro_first ? ' open' : ''; ?>>
				<summary><?php echo esc_html( $wcac_pro_question ); ?></summary>
				<p class="wcac-pro-muted"><?php echo esc_html( $wcac_pro_answer ); ?></p>
			</details>
			<?php $wcac_pro_first = false; ?>
		<?php endforeach; ?>
	</div>

	<div class="wcac-pro-final">
		<span class="wcac-pro-stripe wcac-pro-stripe-1" aria-hidden="true"></span>
		<span class="wcac-pro-stripe wcac-pro-stripe-2" aria-hidden="true"></span>
		<div class="wcac-pro-final-body">
			<h3><?php esc_html_e( 'More than one AI app? Give each its own limits.', 'windcodex-ai-agent-control' ); ?></h3>
			<p><?php esc_html_e( 'Your current permissions and connected apps move to PRO.', 'windcodex-ai-agent-control' ); ?></p>
			<?php $wcac_pro_trust(); ?>
			<a class="wcac-pro-btn-white" href="<?php echo esc_url( $wcac_pro_url ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Get started with PRO', 'windcodex-ai-agent-control' ); ?></a>
		</div>
	</div>
</div>
