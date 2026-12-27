my $old = <<'OLD';
        $suffix = $this->get_completion_suffix();
        $defaultvalues
OLD
chop $old;
my $new = <<'NEW';
        $suffix = '';
        $defaultvalues
NEW
chop $new;
s/\Q$old\E/$new/ or die "F01 did not match";
