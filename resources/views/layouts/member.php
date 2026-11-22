<!DOCTYPE html>
<html lang="en"<?= color_scheme_attributes() ?>>
<head>
	<meta charset="utf-8">
	<meta http-equiv="X-UA-Compatible" content="IE=edge,chrome=1">
	<meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no">
	<?= color_scheme_script() ?>
	<link rel="icon" type="image/png" sizes="32x32" href="/favicon.png">

	<title><?= isset( $Title ) ? $Title : 'Member Portal' ?></title>
	<meta name="description" content="<?= isset( $Description ) ? $Description : '' ?>">

	<link href="https://cdn.jsdelivr.net/npm/bootswatch@5.3.7/dist/<?= htmlspecialchars($theme) ?>/bootstrap.min.css" rel="stylesheet">
	<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
	<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/js/bootstrap.bundle.min.js"></script>
</head>
<body class="pb-5">
<nav class="navbar navbar-expand-lg navbar-dark bg-primary fixed-top" role="navigation">
	<div class="container-fluid">
		<a class="navbar-brand d-flex align-items-center" href="<?= htmlspecialchars( member_home() ) ?>">
			<img src="/icon.png" alt="Logo" height="28" class="me-2" />
			<span><?= htmlspecialchars($siteName) ?> - Member Portal</span>
		</a>
		<button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
			<span class="navbar-toggler-icon"></span>
		</button>
		<div class="collapse navbar-collapse" id="navbarNav">
			<?php if( $currentUser ): ?>
				<?php $currentPath = (string)( parse_url( $_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH ) ?? '/' ); ?>
				<ul class="navbar-nav me-auto">
					<?php foreach( member_navigation()->items() as $navItem ): ?>
						<?php $isActive = $navItem->isActive( $currentPath ); ?>
						<li class="nav-item">
							<a class="nav-link<?= $isActive ? ' active' : '' ?>" href="<?= htmlspecialchars( $navItem->url() ) ?>"<?= $isActive ? ' aria-current="page"' : '' ?>>
								<?php if( $navItem->icon ): ?><i class="bi bi-<?= htmlspecialchars( $navItem->icon ) ?>"></i> <?php endif; ?><?= htmlspecialchars( $navItem->label ) ?>
							</a>
						</li>
					<?php endforeach; ?>
				</ul>
				<ul class="navbar-nav ms-auto align-items-lg-center">
					<?php if( $memberHeaderSlot = member_header_slot() ): ?>
						<li class="nav-item"><?php require $memberHeaderSlot; ?></li>
					<?php endif; ?>
					<li class="nav-item dropdown">
						<button class="btn nav-link d-flex align-items-center border-0" type="button" id="userDropdown" data-bs-toggle="dropdown" aria-expanded="false">
							<img src="<?= gravatar_url($currentUser->getEmail(), 32) ?>" class="rounded-circle" width="32" height="32" alt="<?= htmlspecialchars($currentUser->getUsername()) ?>" onerror="this.onerror=null; this.src='data:image/svg+xml,<svg xmlns=%22http://www.w3.org/2000/svg%22 width=%2232%22 height=%2232%22 fill=%22%23ffffff%22 viewBox=%220 0 16 16%22><circle cx=%228%22 cy=%228%22 r=%228%22 fill=%22%236c757d%22/><path d=%22M8 8a3 3 0 1 0 0-6 3 3 0 0 0 0 6zm2-3a2 2 0 1 1-4 0 2 2 0 0 1 4 0zm4 8c0 1-1 1-1 1H3s-1 0-1-1 1-4 6-4 6 3 6 4zm-1-.004c-.001-.246-.154-.986-.832-1.664C11.516 10.68 10.289 10 8 10c-2.29 0-3.516.68-4.168 1.332-.678.678-.83 1.418-.832 1.664h10z%22 fill=%22%23ffffff%22/></svg>';">
						</button>
						<ul class="dropdown-menu dropdown-menu-end" aria-labelledby="userDropdown">
							<li><h6 class="dropdown-header"><?= htmlspecialchars($currentUser->getUsername()) ?></h6></li>
							<?php $userNavItems = member_navigation()->userItems(); ?>
							<?php if( $userNavItems ): ?>
								<li><hr class="dropdown-divider"></li>
								<?php foreach( $userNavItems as $navItem ): ?>
									<li><a class="dropdown-item" href="<?= htmlspecialchars( $navItem->url() ) ?>"><?php if( $navItem->icon ): ?><i class="bi bi-<?= htmlspecialchars( $navItem->icon ) ?> me-2"></i><?php endif; ?><?= htmlspecialchars( $navItem->label ) ?></a></li>
								<?php endforeach; ?>
							<?php endif; ?>
							<li><hr class="dropdown-divider"></li>
							<li>
								<form method="POST" action="<?= route_path('logout') ?>" class="px-2">
									<?= csrf_field() ?>
									<button type="submit" class="dropdown-item"><i class="bi bi-box-arrow-right me-2"></i>Logout</button>
								</form>
							</li>
						</ul>
					</li>
				</ul>
			<?php endif; ?>
		</div>
	</div>
</nav>
<div class="container-fluid pt-5 mt-4">
	<?php foreach( member_flash() as $flashMessage ): ?>
		<?php $flashClass = [ 'error' => 'danger', 'success' => 'success', 'warning' => 'warning' ][ $flashMessage['type'] ] ?? 'info'; ?>
		<div class="alert alert-<?= $flashClass ?> alert-dismissible fade show" role="alert">
			<?= htmlspecialchars( $flashMessage['message'] ) ?>
			<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
		</div>
	<?php endforeach; ?>
	<?= $content ?>
	<hr class="mt-5">
	<footer class="footer" role="presentation">
		<?php if( $appVersion ): ?>
		<div class="text-center small">
			<?= htmlspecialchars($appVersion) ?>
		</div>
		<?php endif; ?>
		<div class="text-center small">
			Powered by <a href="https://neuronphp.com" target="_blank">NeuronCMS</a>.
		</div>
	</footer>
</div>
</body>
</html>
