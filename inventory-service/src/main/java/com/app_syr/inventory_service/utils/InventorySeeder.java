package com.app_syr.inventory_service.utils;

import com.app_syr.inventory_service.entity.InventoryItem;
import com.app_syr.inventory_service.repository.InventoryItemRepository;
import org.springframework.boot.CommandLineRunner;
import org.springframework.stereotype.Component;

import java.io.BufferedReader;
import java.io.InputStreamReader;
import java.util.ArrayList;
import java.util.List;
import java.util.UUID;

//@Component
public class InventorySeeder implements CommandLineRunner {

    private final InventoryItemRepository repository;

    public InventorySeeder(InventoryItemRepository repository) {
        this.repository = repository;
    }

    @Override
    public void run(String... args) throws Exception {
        if (repository.count() > 0) {
            return;
        }

        List<InventoryItem> chunk = new ArrayList<>();
        int chunkSize = 1000;

        try (BufferedReader reader = new BufferedReader(new InputStreamReader(
                getClass().getResourceAsStream("/products_uuids.csv")))) {

            String line;
            // Skip the CSV header row
            reader.readLine();

            while ((line = reader.readLine()) != null) {
                line = line.trim();
                if (line.isEmpty()) {
                    continue; // Skip empty rows
                }

                // Split by comma in case there are multiple columns in the CSV
                String[] columns = line.split(",");
                String uuidString = columns[0].trim();

                // Remove leading and trailing double quotes if they exist
                if (uuidString.startsWith("\"") && uuidString.endsWith("\"")) {
                    uuidString = uuidString.substring(1, uuidString.length() - 1);
                }

                // Remove hidden Byte Order Marks (BOM) if present from file encoding
                if (uuidString.startsWith("\uFEFF")) {
                    uuidString = uuidString.substring(1);
                }

                // Validate exact length before parsing to avoid exceptions
                if (uuidString.length() != 36) {
                    System.err.println("Skipping invalid UUID line: " + line);
                    continue;
                }

                UUID productId = UUID.fromString(uuidString);

                InventoryItem item = new InventoryItem();
                item.setProductId(productId);
                item.setOnHand((long) (Math.random() * 500));
                item.setReserved(0L);

                chunk.add(item);

                if (chunk.size() == chunkSize) {
                    repository.saveAll(chunk);
                    chunk.clear();
                }
            }

            // Save any remaining items left in the final chunk
            if (!chunk.isEmpty()) {
                repository.saveAll(chunk);
            }
        }
    }
}
