<?php
/**
 * Syntax check for every PHP file in the repo without `php -l`
 * (php-wasm cannot spawn processes): token_get_all() with TOKEN_PARSE throws ParseError.
 *
 * Usage: php tools/lint.php /path/to/repo
 */

$root   = rtrim( $argv[1] ?? __DIR__ . '/..', '/' );
$errors = 0;
$count  = 0;
$it     = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $root, FilesystemIterator::SKIP_DOTS ) );
foreach ( $it as $file ) {
	$path = $file->getPathname();
	if ( substr( $path, -4 ) !== '.php' || false !== strpos( $path, '/node_modules/' ) || false !== strpos( $path, '/dist/' ) ) {
		continue;
	}
	++$count;
	try {
		token_get_all( file_get_contents( $path ), TOKEN_PARSE );
	} catch ( ParseError $e ) {
		++$errors;
		echo "ERROR {$path}:{$e->getLine()} {$e->getMessage()}\n";
	}
}
echo "{$count} files checked, {$errors} syntax errors\n";
exit( $errors ? 1 : 0 );
