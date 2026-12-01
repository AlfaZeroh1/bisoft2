<?php
/**
 * Content types managed by the generic CRUD screen (admin/manage.php).
 *
 * Field types: text, slug, url, textarea, lines, richtext, image, number,
 *              checkbox, select, icon, datetime
 */

function entities(): array
{
    $status = ['type' => 'checkbox', 'label' => 'Published', 'default' => 1];
    $sort   = ['type' => 'number', 'label' => 'Sort order', 'default' => 0, 'help' => 'Lower numbers show first.'];

    return [
        'services' => [
            'label' => 'Services', 'singular' => 'service', 'icon' => 'ri-stack-line',
            'order' => 'sort_order, id', 'search' => ['title', 'excerpt'],
            'list'  => ['title' => 'Title', 'is_featured' => 'Featured', 'sort_order' => 'Order', 'status' => 'Status'],
            'view'  => 'service.php?slug=',
            'fields' => [
                'title'       => ['type' => 'text', 'label' => 'Title', 'required' => true],
                'slug'        => ['type' => 'slug', 'label' => 'URL slug', 'from' => 'title'],
                'icon'        => ['type' => 'icon', 'label' => 'Icon', 'default' => 'ri-code-s-slash-line'],
                'excerpt'     => ['type' => 'textarea', 'label' => 'Short description', 'rows' => 2],
                'body'        => ['type' => 'richtext', 'label' => 'Full description'],
                'features'    => ['type' => 'lines', 'label' => 'Key features', 'help' => 'One per line.'],
                'image'       => ['type' => 'image', 'label' => 'Cover image'],
                'is_featured' => ['type' => 'checkbox', 'label' => 'Feature on homepage'],
                'sort_order'  => $sort,
                'status'      => $status,
            ],
        ],
        'projects' => [
            'label' => 'Projects', 'singular' => 'project', 'icon' => 'ri-folder-chart-line',
            'order' => 'sort_order, id DESC', 'search' => ['title', 'client', 'category'],
            'list'  => ['image' => '', 'title' => 'Title', 'category' => 'Category', 'is_featured' => 'Featured', 'status' => 'Status'],
            'view'  => 'project.php?slug=',
            'fields' => [
                'title'       => ['type' => 'text', 'label' => 'Project name', 'required' => true],
                'slug'        => ['type' => 'slug', 'label' => 'URL slug', 'from' => 'title'],
                'client'      => ['type' => 'text', 'label' => 'Client', 'half' => true],
                'category'    => ['type' => 'text', 'label' => 'Category', 'half' => true, 'help' => 'Used for portfolio filters, e.g. ERP, Data Analytics.'],
                'excerpt'     => ['type' => 'textarea', 'label' => 'Summary', 'rows' => 2],
                'body'        => ['type' => 'richtext', 'label' => 'Case study'],
                'tech_stack'  => ['type' => 'text', 'label' => 'Tech stack', 'help' => 'Comma-separated, e.g. PHP, MySQL, Flutter'],
                'url'         => ['type' => 'url', 'label' => 'Live URL'],
                'image'       => ['type' => 'image', 'label' => 'Cover image'],
                'is_featured' => ['type' => 'checkbox', 'label' => 'Feature on homepage'],
                'sort_order'  => $sort,
                'status'      => $status,
            ],
        ],
        'posts' => [
            'label' => 'Blog posts', 'singular' => 'post', 'icon' => 'ri-article-line',
            'order' => 'published_at DESC', 'search' => ['title', 'category', 'excerpt'],
            'list'  => ['image' => '', 'title' => 'Title', 'category' => 'Category', 'published_at' => 'Published', 'status' => 'Status'],
            'view'  => 'post.php?slug=',
            'fields' => [
                'title'        => ['type' => 'text', 'label' => 'Title', 'required' => true],
                'slug'         => ['type' => 'slug', 'label' => 'URL slug', 'from' => 'title'],
                'category'     => ['type' => 'text', 'label' => 'Category', 'half' => true],
                'author'       => ['type' => 'text', 'label' => 'Author', 'half' => true, 'default_user' => true],
                'excerpt'      => ['type' => 'textarea', 'label' => 'Excerpt', 'rows' => 2],
                'body'         => ['type' => 'richtext', 'label' => 'Article'],
                'image'        => ['type' => 'image', 'label' => 'Featured image'],
                'published_at' => ['type' => 'datetime', 'label' => 'Publish date', 'help' => 'Future dates are scheduled.'],
                'status'       => $status,
            ],
        ],
        'team' => [
            'label' => 'Team', 'singular' => 'member', 'icon' => 'ri-team-line',
            'order' => 'sort_order, id', 'search' => ['name', 'role'],
            'list'  => ['photo' => '', 'name' => 'Name', 'role' => 'Role', 'sort_order' => 'Order', 'status' => 'Status'],
            'fields' => [
                'name'       => ['type' => 'text', 'label' => 'Full name', 'required' => true, 'half' => true],
                'role'       => ['type' => 'text', 'label' => 'Role / title', 'half' => true],
                'bio'        => ['type' => 'textarea', 'label' => 'Short bio', 'rows' => 3],
                'photo'      => ['type' => 'image', 'label' => 'Photo'],
                'linkedin'   => ['type' => 'url', 'label' => 'LinkedIn URL', 'half' => true],
                'twitter'    => ['type' => 'url', 'label' => 'X / Twitter URL', 'half' => true],
                'github'     => ['type' => 'url', 'label' => 'GitHub URL'],
                'sort_order' => $sort,
                'status'     => $status,
            ],
        ],
        'testimonials' => [
            'label' => 'Testimonials', 'singular' => 'testimonial', 'icon' => 'ri-chat-quote-line',
            'order' => 'sort_order, id', 'search' => ['name', 'company', 'quote'],
            'list'  => ['name' => 'Name', 'company' => 'Company', 'rating' => 'Rating', 'status' => 'Status'],
            'fields' => [
                'name'       => ['type' => 'text', 'label' => 'Client name', 'required' => true],
                'role'       => ['type' => 'text', 'label' => 'Role', 'half' => true],
                'company'    => ['type' => 'text', 'label' => 'Company', 'half' => true],
                'quote'      => ['type' => 'textarea', 'label' => 'Quote', 'required' => true, 'rows' => 4],
                'photo'      => ['type' => 'image', 'label' => 'Photo'],
                'rating'     => ['type' => 'select', 'label' => 'Rating', 'options' => [5 => '★★★★★', 4 => '★★★★', 3 => '★★★', 2 => '★★', 1 => '★'], 'default' => 5],
                'sort_order' => $sort,
                'status'     => $status,
            ],
        ],
        'pricing' => [
            'label' => 'Pricing', 'singular' => 'plan', 'icon' => 'ri-price-tag-3-line',
            'order' => 'sort_order, id', 'search' => ['name'],
            'list'  => ['name' => 'Plan', 'price' => 'Price', 'is_popular' => 'Highlighted', 'status' => 'Status'],
            'fields' => [
                'name'        => ['type' => 'text', 'label' => 'Plan name', 'required' => true],
                'price'       => ['type' => 'text', 'label' => 'Price', 'required' => true, 'half' => true, 'help' => 'e.g. KSh 15,000'],
                'period'      => ['type' => 'text', 'label' => 'Price note', 'half' => true, 'help' => 'e.g. starting from, per module'],
                'description' => ['type' => 'textarea', 'label' => 'Description', 'rows' => 2],
                'features'    => ['type' => 'lines', 'label' => 'Features', 'help' => 'One per line.'],
                'cta_label'   => ['type' => 'text', 'label' => 'Button label', 'default' => 'Start a project'],
                'is_popular'  => ['type' => 'checkbox', 'label' => 'Highlight this plan'],
                'sort_order'  => $sort,
                'status'      => $status,
            ],
        ],
        'faqs' => [
            'label' => 'FAQs', 'singular' => 'FAQ', 'icon' => 'ri-question-answer-line',
            'order' => 'sort_order, id', 'search' => ['question', 'answer'],
            'list'  => ['question' => 'Question', 'sort_order' => 'Order', 'status' => 'Status'],
            'fields' => [
                'question'   => ['type' => 'text', 'label' => 'Question', 'required' => true],
                'answer'     => ['type' => 'textarea', 'label' => 'Answer', 'required' => true, 'rows' => 4],
                'sort_order' => $sort,
                'status'     => $status,
            ],
        ],
        'stats' => [
            'label' => 'Stats & counters', 'singular' => 'stat', 'icon' => 'ri-numbers-line',
            'order' => 'sort_order, id', 'search' => ['label'],
            'list'  => ['label' => 'Label', 'value' => 'Value', 'suffix' => 'Suffix', 'status' => 'Status'],
            'fields' => [
                'label'      => ['type' => 'text', 'label' => 'Label', 'required' => true],
                'value'      => ['type' => 'number', 'label' => 'Number', 'half' => true],
                'suffix'     => ['type' => 'text', 'label' => 'Suffix', 'half' => true, 'help' => 'e.g. +, %, k'],
                'sort_order' => $sort,
                'status'     => $status,
            ],
        ],
        'pages' => [
            'label' => 'Pages', 'singular' => 'page', 'icon' => 'ri-file-text-line',
            'order' => 'title', 'search' => ['title', 'slug'],
            'list'  => ['title' => 'Title', 'slug' => 'Slug', 'show_in_footer' => 'In footer', 'status' => 'Status'],
            'view'  => 'page.php?slug=',
            'fields' => [
                'title'            => ['type' => 'text', 'label' => 'Title', 'required' => true],
                'slug'             => ['type' => 'slug', 'label' => 'URL slug', 'from' => 'title'],
                'body'             => ['type' => 'richtext', 'label' => 'Content'],
                'meta_description' => ['type' => 'textarea', 'label' => 'SEO description', 'rows' => 2],
                'show_in_footer'   => ['type' => 'checkbox', 'label' => 'Link in footer', 'default' => 1],
                'status'           => $status,
            ],
        ],
    ];
}

function icon_choices(): array
{
    return [
        'ri-code-s-slash-line', 'ri-code-box-line', 'ri-terminal-box-line', 'ri-bar-chart-box-line', 'ri-pie-chart-2-line',
        'ri-line-chart-line', 'ri-database-2-line', 'ri-stack-line', 'ri-smartphone-line', 'ri-global-line', 'ri-cloud-line',
        'ri-server-line', 'ri-shield-keyhole-line', 'ri-lock-2-line', 'ri-router-line', 'ri-wifi-line', 'ri-camera-lens-line',
        'ri-cpu-line', 'ri-robot-2-line', 'ri-brain-line', 'ri-git-branch-line', 'ri-layout-masonry-line', 'ri-palette-line',
        'ri-shopping-cart-2-line', 'ri-bank-card-line', 'ri-hospital-line', 'ri-school-line', 'ri-building-2-line',
        'ri-customer-service-2-line', 'ri-tools-line', 'ri-rocket-2-line', 'ri-flashlight-line',
    ];
}
