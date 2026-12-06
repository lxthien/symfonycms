<?php

namespace App\Twig;

use App\Entity\News;
use App\Entity\NewsCategory;
use App\Schema\SchemaBuilder;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

class SchemaExtension extends AbstractExtension
{
    private $schemaBuilder;

    public function __construct(SchemaBuilder $schemaBuilder)
    {
        $this->schemaBuilder = $schemaBuilder;
    }

    public function getFunctions()
    {
        return array(
            new TwigFunction('schema_site', array($this, 'site'), array('is_safe' => array('html'))),
            new TwigFunction('schema_news', array($this, 'news'), array('is_safe' => array('html'))),
            new TwigFunction('schema_category', array($this, 'category'), array('is_safe' => array('html'))),
            new TwigFunction('schema_calculator', array($this, 'calculator'), array('is_safe' => array('html'))),
            new TwigFunction('schema_build_age', array($this, 'buildAge'), array('is_safe' => array('html'))),
            new TwigFunction('schema_build_density', array($this, 'buildDensity'), array('is_safe' => array('html'))),
            new TwigFunction('schema_breadcrumb', array($this, 'breadcrumb'), array('is_safe' => array('html'))),
            new TwigFunction('schema_url', array($this, 'url')),
        );
    }

    public function site()
    {
        return $this->schemaBuilder->renderSiteGraph();
    }

    public function news(News $post, array $context = array())
    {
        return $this->schemaBuilder->renderNews($post, $context);
    }

    public function category(NewsCategory $category, array $context = array())
    {
        return $this->schemaBuilder->renderCategory($category, $context);
    }

    public function calculator(?News $post = null, array $faqs = array())
    {
        return $this->schemaBuilder->renderCalculator($post, $faqs);
    }

    public function buildAge(?News $post = null, array $faqs = array())
    {
        return $this->schemaBuilder->renderBuildAge($post, $faqs);
    }

    public function buildDensity($title, $description, array $faqs = array())
    {
        return $this->schemaBuilder->renderBuildDensity($title, $description, $faqs);
    }

    public function breadcrumb(array $items)
    {
        return $this->schemaBuilder->renderBreadcrumb($items);
    }

    public function url($path)
    {
        return $this->schemaBuilder->canonicalUrl($path);
    }

}
