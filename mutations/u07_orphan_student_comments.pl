my $old = <<'OLD';
['checklist_comment', 'checklist_comment_student'] as
OLD
chop $old;
my $new = <<'NEW';
['checklist_comment'] as
NEW
chop $new;
s/\Q$old\E/$new/ or die "U07 did not match";
