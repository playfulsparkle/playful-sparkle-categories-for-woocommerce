'use strict';

const crypto = require( 'node:crypto' );
const fs = require( 'node:fs' );
const path = require( 'node:path' );
const AdmZip = require( 'adm-zip' );

const root = path.resolve( __dirname, '..' );
const pluginSlug = 'playful-sparkle-categories-for-woocommerce';
const pluginName = 'Playful Sparkle Product Categories for WooCommerce';
const distDirectory = path.join( root, 'dist' );
let stagingDirectory;
let pluginDirectory;
const archivePath = path.join( distDirectory, `${ pluginSlug }.zip` );
const checksumPath = `${ archivePath }.sha256`;
const maxSizeBytes = 10 * 1024 * 1024;

const requiredFiles = [
	`${ pluginSlug }.php`,
	'src/render.php',
	'src/validate.php',
	'build/block.json',
	'build/block-render.php',
	'build/index.asset.php',
	'build/index.css',
	'build/index.js',
	'build/style-index.css',
	'readme.txt',
	'LICENSE',
];

/**
 * Stops packaging and reports an installation invariant violation.
 *
 * @param {string} message Validation failure description.
 * @returns {never} Throws an Error to the surrounding packaging handler.
 * @throws {Error} Always throws with the supplied message.
 */
function fail( message ) {
	throw new Error( message );
}

/**
 * Verifies that an installation file is regular and remains inside the repository.
 *
 * @param {string} file Absolute source file path.
 * @returns {void}
 * @throws {Error} If the path is missing, symlinked, or outside the project root.
 */
function requireProjectFile( file ) {
	const realRoot = fs.realpathSync( root );
	if (
		! fs.lstatSync( file ).isFile() ||
		! fs.realpathSync( file ).startsWith( realRoot + path.sep )
	) {
		fail( `Installation file must be inside the project: ${ file }` );
	}
}

/**
 * Checks plugin name, slug, version, and distribution metadata consistency.
 *
 * @returns {void}
 * @throws {Error} If package metadata or the readme size is invalid.
 */
function validateMetadata() {
	const pluginHeader = fs.readFileSync(
		path.join( root, `${ pluginSlug }.php` ),
		'utf8'
	);
	const readme = fs.readFileSync( path.join( root, 'readme.txt' ), 'utf8' );
	const packageJson = JSON.parse(
		fs.readFileSync( path.join( root, 'package.json' ), 'utf8' )
	);
	const pluginNameMatch = pluginHeader.match(
		/^\s*\*\s*Plugin Name:\s*(.+?)\s*$/m
	);
	const textDomainMatch = pluginHeader.match(
		/^\s*\*\s*Text Domain:\s*(\S+)\s*$/m
	);
	const versionMatch = pluginHeader.match( /^\s*\*\s*Version:\s*(\S+)\s*$/m );
	const stableTagMatch = readme.match( /^Stable tag:\s*(\S+)\s*$/m );

	if (
		! pluginNameMatch ||
		pluginNameMatch[ 1 ] !== pluginName ||
		! textDomainMatch ||
		textDomainMatch[ 1 ] !== pluginSlug ||
		packageJson.name !== pluginSlug
	) {
		fail(
			'Plugin Name, main file, Text Domain and package.json name must match the plugin slug.'
		);
	}

	if ( Buffer.byteLength( readme, 'utf8' ) >= 10000 ) {
		fail(
			'readme.txt must remain below 10,000 bytes for reliable WordPress.org parsing.'
		);
	}

	if (
		! versionMatch ||
		! stableTagMatch ||
		versionMatch[ 1 ] !== stableTagMatch[ 1 ] ||
		versionMatch[ 1 ] !== packageJson.version
	) {
		fail(
			'The plugin header version, package.json version and readme Stable tag must match.'
		);
	}
}

/**
 * Copies maintained plugin files and optional translation files into a staging directory.
 *
 * @returns {void}
 * @throws {Error} If required files or directories are unavailable.
 */
function copyPluginFiles() {
	fs.mkdirSync( pluginDirectory, { recursive: true } );

	for ( const relativePath of requiredFiles ) {
		const source = path.join( root, relativePath );
		if ( ! fs.existsSync( source ) || ! fs.lstatSync( source ).isFile() ) {
			fail( `Required installation file is missing: ${ relativePath }` );
		}
		requireProjectFile( source );

		const destination = path.join( pluginDirectory, relativePath );
		fs.mkdirSync( path.dirname( destination ), { recursive: true } );
		fs.copyFileSync( source, destination );
	}

	for ( const relativeDirectory of [ 'build' ] ) {
		const source = path.join( root, relativeDirectory );
		if (
			! fs.existsSync( source ) ||
			! fs.lstatSync( source ).isDirectory()
		) {
			fail(
				`Required installation directory is missing: ${ relativeDirectory }`
			);
		}

		copyDirectory(
			source,
			path.join( pluginDirectory, relativeDirectory )
		);
	}

	const languagesDirectory = path.join( root, 'languages' );
	if ( fs.existsSync( languagesDirectory ) ) {
		if ( ! fs.lstatSync( languagesDirectory ).isDirectory() ) {
			fail( 'The languages directory must not be a symlink.' );
		}
		const languageFiles = fs
			.readdirSync( languagesDirectory )
			.filter( ( name ) => /\.(?:mo|po)$/i.test( name ) );

		if ( languageFiles.length > 0 ) {
			const destinationDirectory = path.join(
				pluginDirectory,
				'languages'
			);
			fs.mkdirSync( destinationDirectory, { recursive: true } );

			for ( const file of languageFiles ) {
				requireProjectFile( path.join( languagesDirectory, file ) );
				fs.copyFileSync(
					path.join( languagesDirectory, file ),
					path.join( destinationDirectory, file )
				);
			}
		}
	}
}

/**
 * Recursively copies a source directory while excluding generated PHP duplicates.
 *
 * @param {string} source Absolute source directory.
 * @param {string} destination Absolute destination directory.
 * @returns {void}
 * @throws {Error} If an unsupported entry or packaging invariant is encountered.
 */
function copyDirectory( source, destination ) {
	fs.mkdirSync( destination, { recursive: true } );

	for ( const entry of fs.readdirSync( source, { withFileTypes: true } ) ) {
		if (
			source === path.join( root, 'build' ) &&
			[ 'render.php', 'validate.php' ].includes( entry.name )
		) {
			continue;
		}
		const sourcePath = path.join( source, entry.name );
		const destinationPath = path.join( destination, entry.name );

		if ( entry.isDirectory() ) {
			copyDirectory( sourcePath, destinationPath );
		} else if ( entry.isFile() ) {
			fs.copyFileSync( sourcePath, destinationPath );
		} else {
			fail(
				`Unsupported entry in installation directory: ${ sourcePath }`
			);
		}
	}
}

/**
 * Creates the staged ZIP archive and its SHA-256 checksum.
 *
 * @returns {{archiveSize: number, digest: string}} Final archive size and hexadecimal digest.
 * @throws {Error} If the archive or required entries are invalid.
 */
function createZip() {
	const stagedArchive = path.join( stagingDirectory, `${ pluginSlug }.zip` );
	const stagedChecksum = `${ stagedArchive }.sha256`;
	const zip = new AdmZip();
	zip.addLocalFolder( pluginDirectory, pluginSlug );
	zip.writeZip( stagedArchive );

	if (
		! fs.existsSync( stagedArchive ) ||
		fs.statSync( stagedArchive ).size === 0
	) {
		fail( 'The installation ZIP was not created or is empty.' );
	}

	const archive = new AdmZip( stagedArchive );
	const archiveEntries = new Set(
		archive.getEntries().map( ( entry ) => entry.entryName )
	);

	for ( const relativePath of requiredFiles ) {
		const zipPath = `${ pluginSlug }/${ relativePath }`;
		if ( ! archiveEntries.has( zipPath ) ) {
			fail( `The generated installation ZIP is missing: ${ zipPath }` );
		}
	}

	const archiveSize = fs.statSync( stagedArchive ).size;
	if ( archiveSize >= maxSizeBytes ) {
		fail( 'The installation ZIP exceeds the WordPress.org 10 MB limit.' );
	}

	const digest = crypto
		.createHash( 'sha256' )
		.update( fs.readFileSync( stagedArchive ) )
		.digest( 'hex' );
	fs.writeFileSync(
		stagedChecksum,
		`${ digest }  ${ pluginSlug }.zip\n`,
		'utf8'
	);
	fs.renameSync( stagedArchive, archivePath );
	fs.renameSync( stagedChecksum, checksumPath );

	return { archiveSize, digest };
}

try {
	if (
		fs.existsSync( distDirectory ) &&
		! fs.lstatSync( distDirectory ).isDirectory()
	) {
		fail(
			'The distribution path must be a real directory, not a symlink.'
		);
	}
	fs.mkdirSync( distDirectory, { recursive: true } );
	if (
		path.dirname( fs.realpathSync( distDirectory ) ) !==
		fs.realpathSync( root )
	) {
		fail(
			'The distribution directory must be inside the project directory.'
		);
	}
	for ( const output of [ archivePath, checksumPath ] ) {
		if ( fs.existsSync( output ) && ! fs.lstatSync( output ).isFile() ) {
			fail( `Output must be a regular file: ${ output }` );
		}
	}
	stagingDirectory = fs.mkdtempSync(
		path.join( distDirectory, '.ps-wc-categories-' )
	);
	pluginDirectory = path.join( stagingDirectory, pluginSlug );
	for ( const relativePath of requiredFiles ) {
		const absolutePath = path.join( root, relativePath );
		if (
			! fs.existsSync( absolutePath ) ||
			! fs.lstatSync( absolutePath ).isFile()
		) {
			fail(
				`Cannot create the installation ZIP. Required file is missing: ${ relativePath }`
			);
		}
	}

	validateMetadata();
	copyPluginFiles();
	const { archiveSize, digest } = createZip();

	process.stdout.write(
		`Created ${ path.relative( root, archivePath ) } (${ archiveSize } bytes).\n`
	);
	process.stdout.write( `SHA-256: ${ digest }\n` );
} catch ( error ) {
	process.stderr.write(
		`Unable to create the plugin ZIP: ${ error.message }\n`
	);
	process.exitCode = 1;
} finally {
	if ( stagingDirectory ) {
		fs.rmSync( stagingDirectory, { recursive: true, force: true } );
	}
}
