export interface SkillTaxonomySkill {
  id: number;
  name: string;
  slug?: string | null;
  description?: string | null;
  isActive?: boolean;
  subCategoryId?: number;
  expertsCount?: number;
  appointmentsCount?: number;
}

export interface SkillTaxonomySubCategory {
  id: number;
  name: string;
  slug?: string | null;
  description?: string | null;
  displayOrder?: number | null;
  isActive?: boolean;
  categoryId?: number;
  skillsCount?: number;
  skills: SkillTaxonomySkill[];
}

export interface SkillTaxonomyCategory {
  id: number;
  name: string;
  slug?: string | null;
  icon?: string | null;
  description?: string | null;
  displayOrder?: number | null;
  isActive?: boolean;
  subCategoriesCount?: number;
  skillsCount?: number;
  subCategories: SkillTaxonomySubCategory[];
}

type RawSkill = {
  id: number;
  name: string;
  slug?: string | null;
  description?: string | null;
  isActive?: boolean;
  is_active?: boolean;
  subCategoryId?: number;
  sub_category_id?: number;
  expertsCount?: number;
  experts_count?: number;
  appointmentsCount?: number;
  appointments_count?: number;
};

type RawSubCategory = {
  id: number;
  name: string;
  slug?: string | null;
  description?: string | null;
  displayOrder?: number | null;
  display_order?: number | null;
  isActive?: boolean;
  is_active?: boolean;
  categoryId?: number;
  category_id?: number;
  skillsCount?: number;
  skills_count?: number;
  skills?: RawSkill[];
};

type RawCategory = {
  id: number;
  name: string;
  slug?: string | null;
  icon?: string | null;
  description?: string | null;
  displayOrder?: number | null;
  display_order?: number | null;
  isActive?: boolean;
  is_active?: boolean;
  subCategoriesCount?: number;
  sub_categories_count?: number;
  skillsCount?: number;
  skills_count?: number;
  subCategories?: RawSubCategory[];
  sub_categories?: RawSubCategory[];
};

const normalizeActive = (value: boolean | undefined): boolean =>
  value === undefined ? true : value;

export const normalizeSkillTaxonomy = (
  categories: RawCategory[],
): SkillTaxonomyCategory[] =>
  categories.map((category) => ({
    id: category.id,
    name: category.name,
    slug: category.slug,
    icon: category.icon,
    description: category.description,
    displayOrder: category.displayOrder ?? category.display_order ?? null,
    isActive: normalizeActive(category.isActive ?? category.is_active),
    subCategoriesCount:
      category.subCategoriesCount ?? category.sub_categories_count,
    skillsCount: category.skillsCount ?? category.skills_count,
    subCategories: (category.subCategories ?? category.sub_categories ?? []).map(
      (subCategory) => ({
        id: subCategory.id,
        name: subCategory.name,
        slug: subCategory.slug,
        description: subCategory.description,
        displayOrder:
          subCategory.displayOrder ?? subCategory.display_order ?? null,
        isActive: normalizeActive(
          subCategory.isActive ?? subCategory.is_active,
        ),
        categoryId: subCategory.categoryId ?? subCategory.category_id,
        skillsCount: subCategory.skillsCount ?? subCategory.skills_count,
        skills: (subCategory.skills ?? []).map((skill) => ({
          id: skill.id,
          name: skill.name,
          slug: skill.slug,
          description: skill.description,
          isActive: normalizeActive(skill.isActive ?? skill.is_active),
          subCategoryId: skill.subCategoryId ?? skill.sub_category_id,
          expertsCount: skill.expertsCount ?? skill.experts_count,
          appointmentsCount: skill.appointmentsCount ?? skill.appointments_count,
        })),
      }),
    ),
  }));

export const findSkillById = (
  categories: SkillTaxonomyCategory[],
  skillId: number,
): SkillTaxonomySkill | null => {
  for (const category of categories) {
    for (const subCategory of category.subCategories) {
      const skill = subCategory.skills.find((item) => item.id === skillId);
      if (skill) return skill;
    }
  }

  return null;
};
