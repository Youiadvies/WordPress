<?php get_header(); ?>
<main style="padding:120px 0 60px;">
    <div class="container">
        <?php if (have_posts()) : while (have_posts()) : the_post(); ?>
            <h1><?php the_title(); ?></h1>
            <div><?php the_content(); ?></div>
        <?php endwhile; endif; ?>
    </div>
</main>
<?php get_footer(); ?>
