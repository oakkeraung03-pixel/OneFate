<section class="table-section" style="background: white; padding: 25px; border-radius: 20px; border: 1px solid #f7d6dc;">
    <div class="table-header">
        <h3 style="margin-bottom: 20px; color: #ff477e;"><i class="fa-solid fa-plus-circle"></i> Create New Post</h3>
    </div>
    
    <form action="admin_post_logic.php" method="POST" enctype="multipart/form-data">
        <!-- Post Title -->
        <div style="margin-bottom: 15px;">
            <label style="display: block; margin-bottom: 5px; font-weight: 600;">Post Title</label>
            <input type="text" name="title" style="width: 100%; padding: 12px; border: 1px solid #f7d6dc; border-radius: 12px; background: #fffafb;" placeholder="Enter post title..." required>
        </div>

        <!-- Post Content -->
        <div style="margin-bottom: 15px;">
            <label style="display: block; margin-bottom: 5px; font-weight: 600;">Content</label>
            <textarea name="content" style="width: 100%; height: 150px; padding: 12px; border: 1px solid #f7d6dc; border-radius: 12px; background: #fffafb;" placeholder="Write your post content here..." required></textarea>
        </div>

        <!-- Image Upload -->
        <div style="margin-bottom: 20px;">
            <label style="display: block; margin-bottom: 5px; font-weight: 600;">Upload Image</label>
            <input type="file" name="post_image" accept="image/*" style="width: 100%; padding: 10px; border: 1px solid #f7d6dc; border-radius: 12px; background: #fffafb;">
        </div>

        <!-- Submit Button -->
        <button type="submit" name="submit_post" style="padding: 12px 30px; background: #ff477e; color: white; border: none; border-radius: 12px; cursor: pointer; font-weight: 600; transition: 0.3s;">
            <i class="fa-solid fa-paper-plane"></i> Publish Post
        </button>
    </form>
</section>