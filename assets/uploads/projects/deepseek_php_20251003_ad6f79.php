// في مكان عرض الصورة في project-details.php و projects.php
<img src="assets/uploads/projects/<?php echo $project['image_url'] ?? 'default-project.jpg'; ?>" 
     class="card-img-top" 
     alt="<?php echo htmlspecialchars($project['title']); ?>"
     style="height: 200px; object-fit: cover;"
     onerror="this.src='data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMzAwIiBoZWlnaHQ9IjIwMCIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj48cmVjdCB3aWR0aD0iMTAwJSIgaGVpZ2h0PSIxMDAlIiBmaWxsPSIjZjhmOGY4Ii8+PHRleHQgeD0iNTAlIiB5PSI1MCUiIGZvbnQtZmFtaWx5PSJBcmlhbCwgc2Fucy1zZXJpZiIgZm9udC1zaXplPSIxNCIgZmlsbD0iIzk5OSIgdGV4dC1hbmNob3I9Im1pZGRsZSIgZHk9Ii4zZW0iPuS7peS4i+ivt+WbvueJhzwvdGV4dD48L3N2Zz4='">