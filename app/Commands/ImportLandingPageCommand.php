<?php

namespace App\Commands;

use Mantle\Console\Command;
use WP_Query;

/**
 * Import landing pages from CSV file.
 *
 * Imports landing pages from a CSV file with associated images.
 * Supports importing ACF fields and uploading images to media library.
 */
class ImportLandingPageCommand extends Command
{
    /**
     * The command signature.
     *
     * @var string
     */
    protected $signature = 'fuse:import-landing-pages 
                            {--csv= : Path to CSV file}
                            {--img= : Path to images directory}';

    /**
     * The command description.
     *
     * @var string
     */
    protected $description = 'Import landing pages from CSV file with images';

    /**
     * Execute the command.
     * Processes CSV file and imports landing pages with images.
     *
     * @return int Exit code (Command::SUCCESS or Command::FAILURE)
     */
    public function handle(): int
    {
        $csvFile = $this->option('csv');
        $imgDir = $this->option('img');

        if (!$csvFile) {
            $this->error('CSV file path is required. Use --csv=path/to/file.csv');
            return Command::FAILURE;
        }

        if (!file_exists($csvFile)) {
            $this->error("CSV file not found: {$csvFile}");
            return Command::FAILURE;
        }

        // Read CSV file
        $csvData = $this->readCsvFile($csvFile);

        if (empty($csvData)) {
            $this->error('No data found in CSV file');
            return Command::FAILURE;
        }

        $this->info('Starting import...');
        $imported = 0;
        $skipped = 0;

        foreach ($csvData as $row) {
            $pageTitle = $row['page_title'] ?? '';

            if (empty($pageTitle)) {
                $this->warn('Skipping row with empty page_title');
                $skipped++;
                continue;
            }

            // Check if post already exists
            $existingPost = new WP_Query([
                'post_type' => 'landing-page',
                'title' => $pageTitle,
                'posts_per_page' => 1,
            ]);

            if ($existingPost->have_posts()) {
                $this->warn("Post with title '{$pageTitle}' already exists. Skipping...");
                $skipped++;
                continue;
            }

            // Create post
            $postId = $this->createLandingPage($row);

            if (is_wp_error($postId)) {
                $this->error("Failed to create post for {$pageTitle}: " . $postId->get_error_message());
                $skipped++;
                continue;
            }

            // Update ACF fields
            $this->updateAcfFields($postId, $row);

            // Handle images
            if ($imgDir) {
                $this->processImages($postId, $row, $imgDir);
            }

            $this->info("Post created for {$pageTitle} with ID: {$postId}");
            $imported++;
        }

        $this->info("Import complete! Imported: {$imported}, Skipped: {$skipped}");

        return Command::SUCCESS;
    }

    /**
     * Read and parse CSV file.
     * Reads CSV file and returns array of rows with headers as keys.
     *
     * @param string $csvFile Path to CSV file to read
     * @return array<array<string, mixed>> Parsed CSV data with headers as keys
     */
    protected function readCsvFile(string $csvFile): array
    {
        $csvData = [];
        $handle = fopen($csvFile, 'r');

        if (!$handle) {
            $this->error("Unable to open CSV file: {$csvFile}");
            return [];
        }

        // Read rows
        while (($data = fgetcsv($handle)) !== false) {
            // Handle multi-line HTML content
            if (count($data) > 1 && strpos($data[0], '<!doctype html>') !== false) {
                $data[0] = implode(' ', array_map('trim', $data));
            }

            $csvData[] = $data;
        }

        fclose($handle);

        if (empty($csvData)) {
            return [];
        }

        // Extract headers (first row)
        $headers = array_shift($csvData);

        // Combine headers with data
        $dataWithHeaders = [];
        foreach ($csvData as $row) {
            if (count($row) === count($headers)) {
                $dataWithHeaders[] = array_combine($headers, $row);
            } else {
                $this->warn('Skipping row due to column count mismatch: ' . implode(', ', $row));
            }
        }

        return $dataWithHeaders;
    }

    /**
     * Create landing page post.
     * Creates a new landing page post from CSV row data.
     *
     * @param array<string, mixed> $row CSV row data containing post information
     * @return int|\WP_Error Post ID on success, WP_Error on failure
     */
    protected function createLandingPage(array $row): int|\WP_Error
    {
        $postArgs = [
            'post_title' => $row['page_title'] ?? '',
            'post_content' => $row['metaDescription'] ?? '',
            'post_status' => 'publish',
            'post_type' => 'landing-page',
        ];

        return wp_insert_post($postArgs);
    }

    /**
     * Update ACF fields for landing page.
     * Updates Advanced Custom Fields for the landing page post.
     *
     * @param int $postId Post ID to update fields for
     * @param array<string, mixed> $row CSV row data containing field values
     * @return void
     */
    protected function updateAcfFields(int $postId, array $row): void
    {
        $fields = [
            'terms_content' => $row['modal_content'] ?? '',
            'bonus_image_alt' => $row['imgAlt'] ?? '',
            'promocode' => $row['promocode'] ?? '',
            'meta_title' => $row['page_title'] ?? '',
            'cta_link' => $row['buttonLink'] ?? '',
            'cta_title' => $row['buttonText'] ?? '',
            'meta_description' => $row['metaDescription'] ?? '',
            'border_color' => $row['headerBorderBottom'] ?? '',
            'background_color' => $row['headerBackgroundColor'] ?? '',
        ];

        foreach ($fields as $fieldName => $value) {
            if (!empty($value)) {
                update_field($fieldName, $value, $postId);
            }
        }
    }

    /**
     * Process and upload images for landing page.
     * Uploads images to media library and updates ACF image fields.
     *
     * @param int $postId Post ID to associate images with
     * @param array<string, mixed> $row CSV row data containing image URLs
     * @param string $imgDir Images directory path where image files are located
     * @return void
     */
    protected function processImages(int $postId, array $row, string $imgDir): void
    {
        $imageFields = [
            'bg_image_sm' => $row['image_background_sm'] ?? '',
            'bg_image_md' => $row['image_background_md'] ?? '',
            'bg_image_xl' => $row['image_background_xl'] ?? '',
            'bonus_image' => $row['imgSrc'] ?? '',
        ];

        foreach ($imageFields as $acfField => $imageUrl) {
            if (empty($imageUrl)) {
                continue;
            }

            $imageFilename = basename($imageUrl);
            $imagePath = $imgDir . '/' . $imageFilename;

            if (!file_exists($imagePath)) {
                $this->warn("Image not found: {$imageFilename}");
                continue;
            }

            // Check if image already exists in media library
            $existingAttachment = get_page_by_title(
                sanitize_file_name($imageFilename),
                OBJECT,
                'attachment'
            );

            if ($existingAttachment) {
                $attachmentId = $existingAttachment->ID;
                $this->info("Image already exists in media library with ID: {$attachmentId}");
            } else {
                // Upload the image
                $upload = wp_upload_bits($imageFilename, null, file_get_contents($imagePath));

                if ($upload['error']) {
                    $this->error("Error uploading file: {$upload['error']}");
                    continue;
                }

                $imagePath = $upload['file'];
                $imageFilename = basename($imagePath);

                // Insert into media library
                $attachment = [
                    'post_mime_type' => mime_content_type($imagePath),
                    'post_title' => sanitize_file_name($imageFilename),
                    'post_content' => '',
                    'post_status' => 'inherit',
                ];

                $attachmentId = wp_insert_attachment($attachment, $imagePath);

                if (is_wp_error($attachmentId)) {
                    $this->error("Error inserting attachment: " . $attachmentId->get_error_message());
                    continue;
                }

                // Generate and update metadata
                require_once ABSPATH . 'wp-admin/includes/image.php';
                $attachmentMetadata = wp_generate_attachment_metadata($attachmentId, $imagePath);
                wp_update_attachment_metadata($attachmentId, $attachmentMetadata);
            }

            // Update ACF field with attachment ID
            update_field($acfField, $attachmentId, $postId);
            $this->info("Updated ACF field '{$acfField}' with attachment ID {$attachmentId}");
        }
    }
}