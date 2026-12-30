<?php

namespace Automatio\Silverstripe;

use Automatio\AutomatioException;
use Automatio\Client;
use Automatio\Desk;
use SilverStripe\Admin\LeftAndMain;
use SilverStripe\CMS\Model\SiteTree;
use SilverStripe\Control\HTTPRequest;
use SilverStripe\Control\HTTPResponse;
use SilverStripe\Core\Convert;
use SilverStripe\Core\Environment;
use SilverStripe\Forms\FieldList;
use SilverStripe\Forms\LiteralField;
use SilverStripe\Security\Security;
use SilverStripe\Security\SecurityToken;
use SilverStripe\Versioned\Versioned;
use SilverStripe\View\Requirements;

/**
 * The section "Research" of the CMS. Its permission is made by the CMS itself: "Access to 'Research' section".
 */
class ResearchAdmin extends LeftAndMain
{
    private static $url_segment = 'automatio';

    private static $menu_title = 'Research';

    private static $menu_icon_class = 'font-icon-search';

    private static $menu_priority = -1;

    private static $allowed_actions = ['desk'];

    protected function init()
    {
        parent::init();
        Requirements::css('automatio/silverstripe-automatio: client/desk.css');
        Requirements::javascript('automatio/silverstripe-automatio: client/desk.js');
        Requirements::javascript('automatio/silverstripe-automatio: client/section.js');
    }

    public function getEditForm($id = null, $fields = null)
    {
        $token = SecurityToken::inst();
        $panel = sprintf(
            '<div class="automatio-section" data-automatio-desk data-url="%s" data-draft="1" data-fields="%s"></div>',
            Convert::raw2att($this->Link('desk')),
            Convert::raw2att(json_encode([$token->getName() => $token->getValue()]))
        );
        // This section edits no record, so it starts from the form the CMS uses for that.
        $form = $this->EmptyForm();
        $form->setFields(FieldList::create(
            LiteralField::create('Intro', '<p>The agent searches the web, opens pages and writes the answer with its sources. Each use spends credits of the site\'s Automatio key.</p>'),
            LiteralField::create('Panel', $panel)
        ));
        return $form;
    }

    /** Answers the panel. LeftAndMain has already refused everyone who may not open this section. */
    public function desk(HTTPRequest $request): HTTPResponse
    {
        if (!$request->isPOST() || !SecurityToken::inst()->checkRequest($request)) {
            return $this->answer(['ok' => false, 'again' => false, 'message' => 'Your session has ended. Reload the page.'], 400);
        }
        $key = (string) Environment::getEnv('AUTOMATIO_API_KEY');
        if ($key === '') {
            return $this->answer(['ok' => false, 'again' => false, 'message' => 'No API key is set. Add AUTOMATIO_API_KEY to the environment of the site.']);
        }
        $user = Security::getCurrentUser();
        $desk = new Desk(new Client($key, null, 'silverstripe'), $key, (string) $user->ID, function (string $title, string $html): array {
            return $this->saveDraft($title, $html);
        });
        return $this->answer($desk->handle($request->postVars()));
    }

    private function saveDraft(string $title, string $html): array
    {
        $class = $this->config()->get('draft_class');
        $parent = (int) $this->config()->get('draft_parent');
        if (!is_a($class, SiteTree::class, true)) {
            throw new AutomatioException('The setting draft_class must name a page type.', 400);
        }
        if (!$class::singleton()->canCreate(null, $parent ? ['Parent' => SiteTree::get()->byID($parent)] : [])) {
            throw new AutomatioException('You may not make pages here.', 403);
        }
        $page = $class::create();
        $page->Title = $title;
        $page->ParentID = $parent;
        // Silverstripe runs shortcodes such as [embed] in HTMLText. A zero width space after
        // the bracket keeps those in an answer as text.
        $page->setField($this->config()->get('draft_field'), preg_replace('/\[(?=[A-Za-z_\/])/', "[\u{200B}", $html));
        $page->writeToStage(Versioned::DRAFT);
        return ['url' => $page->CMSEditLink(), 'message' => 'Saved as a draft.'];
    }

    private function answer(array $data, int $status = 200): HTTPResponse
    {
        return HTTPResponse::create(json_encode($data, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE), $status)
            ->addHeader('Content-Type', 'application/json; charset=utf-8')
            ->addHeader('Cache-Control', 'no-store');
    }
}
