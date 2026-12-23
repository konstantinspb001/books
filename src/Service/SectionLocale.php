<?php

namespace App\Service;

use App\Entity\Section\Section;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\RequestStack;

class SectionLocale
{
    private $em;
    private $requestStack;

    public function __construct(EntityManagerInterface $em, RequestStack $requestStack)
    {
        $this->em = $em;
        $this->requestStack = $requestStack;
    }

    public function current(): string
    {
        $request = $this->requestStack->getCurrentRequest();
        $locale = $request ? $request->query->get('locale', Section::LOCALE_RU) : Section::LOCALE_RU;

        if (!in_array($locale, Section::LOCALES, true)) {
            return Section::LOCALE_RU;
        }

        return $locale;
    }

    public function query(string $locale): string
    {
        return $locale === Section::LOCALE_RU ? '' : '?locale=' . $locale;
    }

    public function ensure(string $locale): void
    {
        if ($locale === Section::LOCALE_RU) {
            return;
        }

        $sources = $this->em->createQuery(
            'SELECT s FROM App\Entity\Section\Section s
             WHERE (s.locale = :ru OR s.locale IS NULL)
               AND (s.status IS NULL OR s.status != :archive)
             ORDER BY s.parent ASC, s.id ASC'
        )
            ->setParameter('ru', Section::LOCALE_RU)
            ->setParameter('archive', Section::STATYS_ARCHIVE)
            ->getResult();

        $map = [];
        $created = false;

        foreach ($sources as $source) {
            $parent = $source->getParent();
            if ($parent && $parent->getStatus() === Section::STATYS_ARCHIVE) {
                continue;
            }

            $existing = $this->findTranslation($source, $locale);
            if ($existing) {
                $map[$source->getId()] = $existing;
                continue;
            }

            $copy = new Section();
            $copy->setLocale($locale);
            $copy->setSource($source);
            $copy->setTitle($source->getTitle());
            $copy->setUrl($source->getUrl());
            $copy->setSort($source->getSort());
            $copy->setBookName($source->getBookName());
            $copy->setIndexNumber($source->getIndexNumber());
            $copy->setStatus($source->getStatus() ?: Section::STATYS_ACTIVE);
            $copy->setText(null);

            if ($parent) {
                $translatedParent = $map[$parent->getId()] ?? $this->findTranslation($parent, $locale);
                $copy->setParent($translatedParent);
            }

            $this->em->persist($copy);
            $map[$source->getId()] = $copy;
            $created = true;
        }

        if ($created) {
            $this->em->flush();
        }

        $this->syncFromSource($locale);
    }

    private function syncFromSource(string $locale): void
    {
        $translations = $this->em->createQuery(
            'SELECT s FROM App\Entity\Section\Section s
             WHERE s.locale = :locale
               AND s.source IS NOT NULL'
        )
            ->setParameter('locale', $locale)
            ->getResult();

        $changed = false;

        foreach ($translations as $translation) {
            $source = $translation->getSource();
            if (!$source) {
                continue;
            }

            if ($translation->getStatus() !== $source->getStatus()) {
                $translation->setStatus($source->getStatus());
                $changed = true;
            }

            if ($translation->getUrl() !== $source->getUrl()) {
                $translation->setUrl($source->getUrl());
                $changed = true;
            }

            if ($translation->getSort() !== $source->getSort()) {
                $translation->setSort($source->getSort());
                $changed = true;
            }
        }

        if ($changed) {
            $this->em->flush();
        }
    }

    public function forLocale(?Section $section, string $locale): ?Section
    {
        if (!$section) {
            return null;
        }

        if ($section->getLocale() === $locale) {
            return $section;
        }

        if ($locale === Section::LOCALE_RU) {
            return $section->getSource() ?: $section;
        }

        $origin = $section->getSource() ?: $section;

        return $this->findTranslation($origin, $locale) ?: $section;
    }

    private function findTranslation(Section $source, string $locale): ?Section
    {
        return $this->em->getRepository(Section::class)->findOneBy([
            'locale' => $locale,
            'source' => $source,
        ]);
    }
}
