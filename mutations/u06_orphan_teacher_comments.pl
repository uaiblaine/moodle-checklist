my $old = <<'OLD';
['checklist_comment', 'checklist_comment_student'] as
OLD
chop $old;
my $new = <<'NEW';
['checklist_comment_student'] as
NEW
chop $new;
s/\Q$old\E/$new/ or die "U06 did not match";
