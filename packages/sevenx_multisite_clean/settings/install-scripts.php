<?php
//
// Created on: <21-Oct-2006 11:26:42 jkn>
//
// Copyright (C) 1999-2014 eZ Systems AS. All rights reserved.
//
// Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
//
// This file is part of Exponential. It may be distributed and/or modified
// under the terms of the GNU General Public License v2.0 (or any later
// version) as published by the Free Software Foundation and appearing in the
// file LICENSE included in the packaging of this file.
//
// This file is provided AS IS with NO WARRANTY OF ANY KIND, INCLUDING
// THE WARRANTY OF DESIGN, MERCHANTABILITY AND FITNESS FOR A PARTICULAR
// PURPOSE.
//
// The GNU General Public License is available at
// https://www.gnu.org/licenses/.
//

/*
 The anonymous install report of this installer to install.exponential.earth
 (POST https://install.exponential.earth/api/v1/telemetry, a "run" of schema 2 of
 https://install.exponential.earth/schema/telemetry.schema.json, channel cjw).

 Each install is reported twice under one random run id, so it counts once: its
 start (eZSitePreInstall) and its result (eZSitePostInstall; a run that ends
 before its result is reported as failed when PHP shuts down). What is sent, and
 nothing else: the run id, the Exponential version, PHP major.minor, the
 database type, whether the run re-installs a site, whether it is our own
 automation (EXP_TELEMETRY_CHANNEL_INTERNAL=1) and the events. No host name,
 address, path, site name, user name or e-mail; the receiver keeps no address.

 Each report is one POST with a short timeout; every error is swallowed, so the
 install never waits long and never fails because of it.

 Off with the environment variable EXP_SETUP_TELEMETRY=0 (also off, no, false,
 disabled) or DO_NOT_TRACK=1, the command line flag --no-telemetry, or
 site.ini [SetupSettings] Telemetry=disabled.

 The run id is the one the caller hands over in EXP_TELEMETRY_RUN (the
 Exponential Installer, the kickstarter), else the setup wizard's, else a new
 random one; it is passed on in EXP_TELEMETRY_RUN and EXP_TELEMETRY_CHANNEL, so
 a kernel report of the same install lands on the same run.
*/
if ( !class_exists( 'expMultisiteInstallTelemetry', false ) )
{
    class expMultisiteInstallTelemetry
    {
        const URL = 'https://install.exponential.earth/api/v1/telemetry';
        const CHANNEL = 'cjw';
        /** Seconds a report may take in all, and to connect */
        const TIMEOUT = 2.0;
        const CONNECT_TIMEOUT = 1.0;
        const DATABASES = array( 'mysqli', 'mysql', 'mariadb', 'postgresql', 'pgsql', 'sqlite', 'sqlite3', 'oracle', 'mongodb', 'mssql', 'duckdb', 'libsql', 'turso' );

        /** @var array|null the fields of the run started, null when none is */
        protected static $run = null;
        protected static $finished = false;
        protected static $shutdownRegistered = false;

        /**
         * Whether reports are sent.
         *
         * @return bool
         */
        public static function enabled()
        {
            try
            {
                foreach ( array( 'EXP_SETUP_TELEMETRY' => array( '0', 'off', 'no', 'false', 'disabled' ),
                                 'DO_NOT_TRACK' => array( '1', 'true', 'yes' ) ) as $name => $off )
                {
                    $value = getenv( $name );
                    if ( $value !== false && in_array( strtolower( trim( (string)$value ) ), $off, true ) )
                        return false;
                }
                if ( isset( $_SERVER['argv'] ) && is_array( $_SERVER['argv'] ) && in_array( '--no-telemetry', $_SERVER['argv'], true ) )
                    return false;
                if ( class_exists( 'eZINI' ) )
                {
                    $ini = eZINI::instance();
                    if ( $ini->hasVariable( 'SetupSettings', 'Telemetry' ) && $ini->variable( 'SetupSettings', 'Telemetry' ) === 'disabled' )
                        return false;
                }
                return true;
            }
            catch ( Throwable $e )
            {
                return false;
            }
        }

        /**
         * Our own automation (demo rebuilds, CI, test installs): EXP_TELEMETRY_CHANNEL_INTERNAL=1.
         *
         * @return bool
         */
        public static function internal()
        {
            $value = getenv( 'EXP_TELEMETRY_CHANNEL_INTERNAL' );
            return $value !== false && in_array( strtolower( trim( (string)$value ) ), array( '1', 'true', 'yes', 'on' ), true );
        }

        /**
         * The run id: handed over by the caller, the setup wizard's, or a new random one.
         *
         * @return string 32 lowercase hex characters
         */
        public static function runId()
        {
            $id = strtolower( trim( (string)getenv( 'EXP_TELEMETRY_RUN' ) ) );
            if ( preg_match( '/^[0-9a-f]{32}$/', $id ) === 1 )
                return $id;
            if ( class_exists( 'expSetupLog' ) && method_exists( 'expSetupLog', 'telemetryId' ) )
            {
                $id = strtolower( (string)expSetupLog::telemetryId() );
                if ( preg_match( '/^[0-9a-f]{32}$/', $id ) === 1 )
                    return $id;
            }
            return bin2hex( random_bytes( 16 ) );
        }

        /**
         * The Exponential version: 6.0.15, or 6.0.16alpha1 for a state other than stable; '' when unknown.
         *
         * @return string
         */
        public static function version()
        {
            $class = class_exists( 'ExponentialSDK' ) ? 'ExponentialSDK' : ( class_exists( 'eZPublishSDK' ) ? 'eZPublishSDK' : '' );
            if ( $class === '' )
                return '';
            $version = (string)$class::version( true, false, false );
            $state = substr( preg_replace( '/[^0-9A-Za-z]/', '', (string)$class::state() ), 0, 16 );
            if ( $state !== '' && $state !== 'stable' )
                $version .= $state;
            return preg_match( '/^\d{1,2}\.\d{1,3}(\.\d{1,4}){0,2}([.+-]?[0-9A-Za-z]{1,16})?$/', $version ) === 1 ? $version : '';
        }

        /**
         * The database type of the install, one of the schema's list or other.
         *
         * @return string
         */
        public static function database()
        {
            try
            {
                $name = strtolower( preg_replace( '/[^A-Za-z0-9]/', '', (string)eZDB::instance()->databaseName() ) );
            }
            catch ( Throwable $e )
            {
                $name = '';
            }
            return in_array( $name, self::DATABASES, true ) ? $name : 'other';
        }

        /**
         * The start of an install (eZSitePreInstall): sends "start" and shows the one-line notice.
         *
         * @param array|false $siteType the setup's site type (only existing_database is read)
         */
        public static function start( $siteType = false )
        {
            try
            {
                self::$run = null;
                self::$finished = false;
                if ( !self::enabled() )
                    return;
                $version = self::version();
                if ( $version === '' )
                    return;
                $reinstall = is_array( $siteType ) && isset( $siteType['existing_database'] ) && class_exists( 'eZStepInstaller' )
                             && (int)$siteType['existing_database'] === (int)eZStepInstaller::DB_DATA_REMOVE;
                $runId = self::runId();
                putenv( 'EXP_TELEMETRY_RUN=' . $runId );
                if ( (string)getenv( 'EXP_TELEMETRY_CHANNEL' ) === '' )
                    putenv( 'EXP_TELEMETRY_CHANNEL=' . self::CHANNEL );
                self::$run = array(
                    'kind' => 'run',
                    'schema' => 2,
                    'run_id' => $runId,
                    'type' => 'install',
                    'channel' => self::CHANNEL,
                    'internal' => self::internal(),
                    'exponential' => $version,
                    'php' => PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION,
                    'db' => self::database(),
                    'reinstall' => $reinstall,
                    'via' => 'server',
                );
                self::notice();
                if ( !self::$shutdownRegistered )
                {
                    self::$shutdownRegistered = true;
                    register_shutdown_function( array( 'expMultisiteInstallTelemetry', 'shutdown' ) );
                }
                self::send( array( 'start' ) );
            }
            catch ( Throwable $e )
            {
                self::$run = null;
            }
        }

        /**
         * The result of the install (eZSitePostInstall), sent once.
         *
         * @param bool $success
         */
        public static function finish( $success )
        {
            if ( self::$run === null || self::$finished )
                return;
            self::$finished = true;
            self::send( $success ? array( 'auto.Final', 'result.success' ) : array( 'result.failure' ) );
        }

        /** A run that started and never reported its result failed (an exception or a fatal error). */
        public static function shutdown()
        {
            self::finish( false );
        }

        /** The one-line notice: on the command line to standard error, always in the debug output. */
        protected static function notice()
        {
            $text = 'Anonymous install report to install.exponential.earth (version, PHP, database type, outcome; ' .
                    'no host, path or names). Off with EXP_SETUP_TELEMETRY=0, DO_NOT_TRACK=1 or --no-telemetry.';
            if ( PHP_SAPI === 'cli' && defined( 'STDERR' ) )
                @fwrite( STDERR, $text . "\n" );
            if ( class_exists( 'eZDebug' ) )
                eZDebug::writeNotice( $text, __METHOD__ );
        }

        /**
         * One POST of the run with $events, at most TIMEOUT seconds; never throws.
         *
         * @param string[] $events
         * @return bool sent and accepted
         */
        protected static function send( array $events )
        {
            try
            {
                if ( self::$run === null )
                    return false;
                $body = json_encode( self::$run + array( 'events' => $events ) );
                if ( !is_string( $body ) || strlen( $body ) > 4096 )
                    return false;
                $agent = 'Exponential-Multisite-Installer/' . self::$run['exponential'];
                if ( function_exists( 'curl_init' ) )
                {
                    $ch = curl_init( self::URL );
                    $options = array(
                        CURLOPT_POST => true,
                        CURLOPT_POSTFIELDS => $body,
                        CURLOPT_HTTPHEADER => array( 'Content-Type: application/json' ),
                        CURLOPT_USERAGENT => $agent,
                        CURLOPT_RETURNTRANSFER => true,
                        CURLOPT_FOLLOWLOCATION => false,
                        CURLOPT_NOSIGNAL => true,
                        CURLOPT_TIMEOUT_MS => (int)( self::TIMEOUT * 1000 ),
                        CURLOPT_CONNECTTIMEOUT_MS => (int)( self::CONNECT_TIMEOUT * 1000 ),
                        CURLOPT_SSL_VERIFYPEER => true,
                    );
                    if ( defined( 'CURLOPT_PROTOCOLS' ) && defined( 'CURLPROTO_HTTPS' ) )
                        $options[CURLOPT_PROTOCOLS] = CURLPROTO_HTTPS;
                    curl_setopt_array( $ch, $options );
                    curl_exec( $ch );
                    $status = (int)curl_getinfo( $ch, CURLINFO_HTTP_CODE );
                    if ( PHP_VERSION_ID < 80000 )
                        curl_close( $ch );
                    return $status >= 200 && $status < 300;
                }
                $context = stream_context_create( array(
                    'http' => array( 'method' => 'POST', 'header' => "Content-Type: application/json\r\nUser-Agent: $agent\r\n",
                                     'content' => $body, 'timeout' => self::TIMEOUT, 'follow_location' => 0, 'ignore_errors' => true ),
                    'ssl' => array( 'verify_peer' => true, 'verify_peer_name' => true ),
                ) );
                $handle = @fopen( self::URL, 'rb', false, $context );
                if ( $handle === false )
                    return false;
                fclose( $handle );
                return true;
            }
            catch ( Throwable $e )
            {
                return false;
            }
        }
    }
}

/*
This get called by ezstep_create_sites.php
*/
function eZSitePreInstall( $siteType = false )
{
    expMultisiteInstallTelemetry::start( $siteType );

    $installer = new sevenxMultiSiteInstaller( array( 'var_dir' => 'var/site' ) );

    $installer->preInstall();
}


/*
This get called by ezstep_create_sites.php
*/
function eZSitePostInstall( &$parameters )
{
    $installer = new sevenxMultiSiteInstaller( $parameters );

    $completed = $installer->postInstall();

    // A post-install that stopped half way is a failed install (eZSiteInstaller::abortedStep())
    $aborted = method_exists( 'eZSiteInstaller', 'abortedStep' ) && eZSiteInstaller::abortedStep();
    expMultisiteInstallTelemetry::finish( $completed !== false && !$aborted );
}



?>