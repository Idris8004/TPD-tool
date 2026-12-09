<?php
/**
 * Lesson download settings: presentations (slides + narration), audio and uploaded video are not
 * downloadable unless the course team allows it; PDF lessons keep their existing default.
 */

if ( 'cli' !== PHP_SAPI ) {
	exit;
}

class LessonDownloadsTest extends LmsTestCase {

	public function test_defaults_keep_media_private() {
		$this->assertFalse( TPD_LMS_Store::sanitize_settings( 'presentation', array() )['allow_download'] );
		$this->assertFalse( TPD_LMS_Store::sanitize_settings( 'audio', array() )['allow_download'] );
		$this->assertFalse( TPD_LMS_Store::sanitize_settings( 'video', array() )['allow_download'] );
		$this->assertTrue( TPD_LMS_Store::sanitize_settings( 'pdf', array() )['allow_download'], 'PDF lessons keep their existing default' );
	}

	public function test_setting_is_saved_when_allowed() {
		foreach ( array( 'presentation', 'audio', 'video', 'pdf' ) as $type ) {
			$this->assertTrue( TPD_LMS_Store::sanitize_settings( $type, array( 'allow_download' => true ) )['allow_download'], $type );
			$this->assertFalse( TPD_LMS_Store::sanitize_settings( $type, array( 'allow_download' => '0' ) )['allow_download'], $type );
		}
		$audio = TPD_LMS_Store::sanitize_settings( 'audio', array( 'audio_url' => 'https://example.test/a.mp3', 'allow_download' => 1 ) );
		$this->assertSame( 'https://example.test/a.mp3', $audio['audio_url'] );
	}
}
