my $old = <<'OLD';

            && $item->teachermark == CHECKLIST_TEACHERMARK_UNDECIDED;
OLD
chop $old;
my $new = <<'NEW';
;
NEW
chop $new;
s/\Q$old\E/$new/ or die "S04 did not match";
