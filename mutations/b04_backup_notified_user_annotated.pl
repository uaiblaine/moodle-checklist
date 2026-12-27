my $old = <<'OLD';
        $compnotification->annotate_ids('user', 'userid');

OLD
chop $old;
my $new = <<'NEW';

NEW
chop $new;
s/\Q$old\E/$new/ or die "B04 did not match";
