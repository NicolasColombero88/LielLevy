# Featured Cases Plugin

## Approach
This plugin solves the exercise as a self-contained WordPress feature.

It includes:
- A **Custom Post Type** named **Featured Case**
- Two native custom fields managed with a meta box:
  - **Case Type**
  - **Settlement Amount**
- A shortcode, **`[featured_cases]`**, that outputs a list of featured cases
- Automatic seeding of **3 demo Featured Case posts** on activation

I used native WordPress APIs instead of ACF so the exercise can run without extra dependencies.

## Setup Instructions
1. Copy the `featured-cases-plugin` folder into `wp-content/plugins/`
2. In WordPress admin, go to **Plugins**
3. Activate **Featured Cases**
4. Add the shortcode below to any page or post:

```text
[featured_cases]
```

Optional: set a different number of items.

```text
[featured_cases posts_per_page="3"]
```

## Notes
- The plugin creates 3 demo posts the first time it is activated.
- You can edit the Featured Case entries from the WordPress admin menu.
- No custom styling is included, per the exercise brief.
