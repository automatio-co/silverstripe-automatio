# Automatio for the Silverstripe CMS

Research inside the CMS. The module adds a "Research" section where the [Automatio](https://automatio.ai) agent can:

- **Research a question**: it searches the web, opens pages and answers with the sources.
- **Write a draft**: an article about your topic. One click saves it as an unpublished page.
- **Check a text**: which statements do public sources confirm or contradict?
- **Read a page**: the text of one public page.

It is for editors who research on the web before they write. It needs an API key of an Automatio account; each use spends credits of that account.

![The research section](docs/panel.png)

## Install

```bash
composer require automatio/silverstripe-automatio
vendor/bin/sake db:build --flush     # CMS 6
vendor/bin/sake dev/build flush=1    # CMS 5
```

Tested in a browser with CMS 6 on PHP 8.4 and CMS 5 on PHP 8.2.

## Set up

1. Make an API key at [automatio.ai/integrations](https://automatio.ai/integrations?tab=api-keys). Switch on agent runs for it and give it a credit limit. New accounts start with 1,000 free credits, without a card.
2. Add it to the environment of the site:

```
AUTOMATIO_API_KEY="aut_..."
```

3. Give the groups that may use it the permission "Access to 'Research' section". Administrators have it already.

Where drafts go is configuration:

```yaml
Automatio\Silverstripe\ResearchAdmin:
  draft_class: Page        # the page type of a draft
  draft_field: Content     # the field that takes the article
  draft_parent: 0          # the id of the page above it, 0 is the top level
```

Saving a draft also follows the permissions for making pages. A person can read only the tasks they started.

## Good to know

- A task takes from ten seconds to several minutes. The browser asks for the result every few seconds, and you can leave the section and come back.
- What you type in the section is sent to automatio.ai, nothing else from your site. See the [privacy policy](https://automatio.ai/privacy). Prices are in the [API documentation](https://automatio.ai/api-docs).
- An AI writes the answers. Check the sources before you publish. HTML in an answer is saved as text.

MIT licence. Questions: support@automatio.ai
