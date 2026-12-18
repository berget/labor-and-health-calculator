<?php

declare(strict_types=1);

namespace LaborAndHealthCalculator\Leave;

/**
 * Statutory leaves under the Regulations for Leave-Taking of Workers and the Gender Equality in Employment Act.
 */
enum LeaveType: string
{
    case Marriage = 'marriage';
    /** Death of a parent, adoptive or step parent, or spouse. */
    case BereavementParentOrSpouse = 'bereavement_parent_or_spouse';
    /** Death of a grandparent, child, or the spouse's parent. */
    case BereavementGrandparentOrChild = 'bereavement_grandparent_or_child';
    /** Death of a great-grandparent, sibling, or the spouse's grandparent. */
    case BereavementSibling = 'bereavement_sibling';
    /** Ordinary sickness or injury without a hospital stay, per year. */
    case SickLeave = 'sick_leave';
    /** Personal leave, per year. */
    case PersonalLeave = 'personal_leave';
    /** Maternity leave around childbirth. */
    case Maternity = 'maternity';
    case MiscarriageThreeMonthsOrMore = 'miscarriage_three_months_or_more';
    case MiscarriageTwoToThreeMonths = 'miscarriage_two_to_three_months';
    case MiscarriageUnderTwoMonths = 'miscarriage_under_two_months';
    case PrenatalCheckup = 'prenatal_checkup';
    /** Leave to accompany a spouse to prenatal checkups and around the birth. */
    case Paternity = 'paternity';
    /** Child care leave, per child. */
    case ChildCare = 'child_care';
}
